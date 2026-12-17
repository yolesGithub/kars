<?php

namespace Tests\Feature;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use App\Models\Receipt;
use App\Services\Canteen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderingTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $student, array $qty, string $staff = 'Hendra')
    {
        return $this->post(route('order'), ['student' => $student, 'staff' => $staff, 'qty' => $qty]);
    }

    private function stock(string $item): int
    {
        app(KnowledgeBase::class)->refresh();

        return (int) app(Canteen::class)->item(Vocab::ns($item))['stock'];
    }

    private function balance(string $student): int
    {
        app(KnowledgeBase::class)->refresh();

        return app(Canteen::class)->balance(Vocab::ns($student));
    }

    public function test_successful_order_creates_a_receipt_and_updates_stock_and_wallet(): void
    {
        $this->order('Sari', ['Mie_Ayam' => 1, 'Jus_Alpukat' => 1])->assertRedirect(route('orders'));

        $receipt = Receipt::with('lines')->firstOrFail();
        $this->assertSame('R001', $receipt->code);
        $this->assertSame(32000, $receipt->total);
        $this->assertCount(2, $receipt->lines);
        $this->assertSame(11, $this->stock('Mie_Ayam'));
        $this->assertSame(19, $this->stock('Jus_Alpukat'));
        $this->assertSame(18000, $this->balance('Sari'));
    }

    public function test_the_receipt_becomes_knowledge(): void
    {
        $this->order('Sari', ['Mie_Ayam' => 1]);
        $store = app(KnowledgeBase::class)->graph()->store;

        $this->assertTrue($store->holds(Vocab::ns('Receipt_R001'), Vocab::TYPE, Vocab::ns('Receipt')));
        $this->assertTrue($store->holds(Vocab::ns('Sari'), Vocab::ns('orders'), Vocab::ns('Mie_Ayam')));   // rule OrderedFromReceipt
        $this->assertTrue($store->holds(Vocab::ns('Sari'), Vocab::TYPE, Vocab::ns('ActiveCustomer')));
        $this->assertTrue($store->holds(Vocab::ns('Mie_Ayam'), Vocab::ns('orderedBy'), Vocab::ns('Sari'))); // inverse property
    }

    public function test_an_item_ordered_by_two_students_becomes_popular(): void
    {
        // Andi already ordered Jus_Alpukat in the ontology file
        $this->assertFalse(app(KnowledgeBase::class)->graph()->store->holds(Vocab::ns('Jus_Alpukat'), Vocab::TYPE, Vocab::ns('PopularItem')));

        $this->order('Budi', ['Jus_Alpukat' => 1]);

        $this->assertTrue(app(KnowledgeBase::class)->graph()->store->holds(Vocab::ns('Jus_Alpukat'), Vocab::TYPE, Vocab::ns('PopularItem')));
    }

    public function test_selling_the_last_units_changes_the_item_status(): void
    {
        $this->order('Sari', ['Air_Mineral' => 3])->assertRedirect(route('orders'));

        $store = app(KnowledgeBase::class)->graph()->store;
        $this->assertTrue($store->holds(Vocab::ns('Air_Mineral'), Vocab::TYPE, Vocab::ns('SoldOutItem')));
        $this->assertFalse($store->holds(Vocab::ns('Air_Mineral'), Vocab::TYPE, Vocab::ns('AvailableItem')));
        $this->assertFalse($store->holds(Vocab::ns('Air_Mineral'), Vocab::TYPE, Vocab::ns('LowStockItem')));

        // and the next customer is refused by the rules
        $this->order('Budi', ['Air_Mineral' => 1])->assertSessionHas('order_errors');
        $this->assertSame(1, Receipt::count());
    }

    public function test_student_who_cannot_afford_an_item_is_refused_with_a_reason(): void
    {
        $response = $this->order('Citra', ['Air_Mineral' => 1]);

        $response->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'costs Rp 11.000') && str_contains($e[0], 'Rp 3.000 short'));
        $this->assertSame(0, Receipt::count());
        $this->assertSame(3, $this->stock('Air_Mineral'));
        $this->assertSame(8000, $this->balance('Citra'));
    }

    public function test_sold_out_item_is_refused(): void
    {
        $this->order('Sari', ['Es_Campur' => 1])->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'sold out'));
        $this->assertSame(0, Receipt::count());
    }

    public function test_more_than_the_stock_is_refused(): void
    {
        $this->order('Sari', ['Sate_Ayam' => 5])->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'Only 4'));
        $this->assertSame(4, $this->stock('Sate_Ayam'));
    }

    public function test_total_above_the_wallet_is_refused(): void
    {
        // Andi holds 15.000: one juice is fine, two are not
        $this->order('Andi', ['Jus_Alpukat' => 2])->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'Rp 24.000'));
        $this->assertSame(15000, $this->balance('Andi'));
    }

    public function test_empty_order_quantity_limit_and_unknown_staff_are_refused(): void
    {
        $this->order('Sari', [])->assertSessionHas('order_errors', fn ($e) => $e === ['Choose at least one item.']);
        $this->order('Sari', ['Es_Teh' => 6])->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'At most 5'));
        $this->order('Sari', ['Es_Teh' => 1], 'Sari')->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'staff'));
        $this->assertSame(0, Receipt::count());
    }

    public function test_an_inconsistent_knowledge_base_blocks_ordering(): void
    {
        $broken = tempnam(sys_get_temp_dir(), 'rdf');
        $xml = str_replace('</rdf:RDF>', '<rdf:Description rdf:about="' . Vocab::ns('Nasi_Rames') . '"><rdf:type rdf:resource="' . Vocab::ns('Drink') . '"/></rdf:Description></rdf:RDF>',
            file_get_contents(config('knowledge.ontology')));
        file_put_contents($broken, $xml);
        config(['knowledge.ontology' => $broken]);
        app()->forgetInstance(KnowledgeBase::class);
        app()->forgetInstance(Canteen::class);

        $this->order('Sari', ['Es_Teh' => 1])->assertSessionHas('order_errors', fn ($e) => str_contains($e[0], 'inconsistent'));
        $this->get(route('menu'))->assertOk()->assertSee('Knowledge base inconsistent');
        unlink($broken);
    }

    public function test_top_up_restock_and_reset(): void
    {
        $this->post(route('manage.top-up'), ['student' => 'Citra', 'amount' => 20000])->assertSessionHas('success');
        $this->post(route('manage.restock'), ['item' => 'Es_Campur', 'quantity' => 6])->assertSessionHas('success');
        $this->assertSame(28000, $this->balance('Citra'));
        $this->assertSame(6, $this->stock('Es_Campur'));

        // Citra can now buy the es campur that used to be sold out
        $this->order('Citra', ['Es_Campur' => 1])->assertRedirect(route('orders'));
        $this->assertSame(13000, $this->balance('Citra'));

        $this->post(route('manage.reset'))->assertRedirect(route('manage'));
        $this->assertSame(8000, $this->balance('Citra'));
        $this->assertSame(0, $this->stock('Es_Campur'));
        $this->assertSame(0, Receipt::count());
    }
}
