<?php

namespace App\Services;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use App\Models\LedgerEntry;
use App\Models\Receipt;
use Illuminate\Support\Facades\DB;

/**
 * Places orders. The decision whether an order is allowed is taken from the knowledge base:
 * the rules must have derived "student canOrder item" and the knowledge must be consistent.
 * Only after that is the receipt written and the ledger updated.
 */
class OrderService
{
    public function __construct(private readonly KnowledgeBase $kb, private readonly Canteen $canteen) {}

    /**
     * @param  array<string,int>  $quantities  item local name => quantity
     * @return array{ok: bool, receipt: ?Receipt, errors: string[]}
     */
    public function place(string $studentLocal, string $staffLocal, array $quantities): array
    {
        return DB::transaction(function () use ($studentLocal, $staffLocal, $quantities) {
            $this->kb->refresh();
            $g = $this->kb->graph();
            $errors = [];

            if (! $g->isConsistent()) {
                return $this->fail(['The knowledge base is inconsistent, so orders are blocked until it is fixed. See the Consistency page.']);
            }

            $studentIri = Vocab::ns($studentLocal);
            $staffIri = Vocab::ns($staffLocal);
            if (! $g->store->holds($studentIri, Vocab::TYPE, Vocab::ns('Student'))) {
                return $this->fail(['Unknown student.']);
            }
            if (! $g->store->holds($staffIri, Vocab::TYPE, Vocab::ns('Staff'))) {
                return $this->fail(['Please choose the staff member who serves the order.']);
            }

            $lines = [];
            $total = 0;
            $max = (int) config('knowledge.max_quantity_per_item');
            foreach ($quantities as $local => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $itemIri = Vocab::ns($local);
                $item = $this->canteen->item($itemIri);
                if (! $item) {
                    $errors[] = "Unknown item \"$local\".";
                    continue;
                }
                if ($qty > $max) {
                    $errors[] = "At most $max of {$item['name']} per order.";
                    continue;
                }
                if (! $g->store->holds($studentIri, Vocab::ns('canOrder'), $itemIri)) {
                    foreach ($this->canteen->whyNot($studentIri, $itemIri) as $reason) {
                        $errors[] = $reason;
                    }
                    continue;
                }
                if ($qty > (int) $item['stock']) {
                    $errors[] = "Only {$item['stock']} of {$item['name']} left, you asked for $qty.";
                    continue;
                }
                $lines[] = ['item' => $local, 'name' => $item['name'], 'qty' => $qty, 'price' => (int) $item['price']];
                $total += $qty * (int) $item['price'];
            }

            if (! $errors && ! $lines) {
                $errors[] = 'Choose at least one item.';
            }
            $balance = $this->canteen->balance($studentIri);
            if (! $errors && $total > $balance) {
                $errors[] = 'The order costs ' . Canteen::idr($total) . ' but the wallet only holds ' . Canteen::idr($balance) . '.';
            }
            if ($errors) {
                return $this->fail($errors);
            }

            $code = 'R' . str_pad((string) ((Receipt::max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);
            $receipt = Receipt::create(['code' => $code, 'student' => $studentLocal, 'staff' => $staffLocal, 'total' => $total]);
            foreach ($lines as $l) {
                $receipt->lines()->create(['item' => $l['item'], 'quantity' => $l['qty'], 'unit_price' => $l['price']]);
                LedgerEntry::create(['subject' => $l['item'], 'property' => 'stockQuantity', 'delta' => -$l['qty'], 'reason' => "Sold on receipt $code"]);
            }
            $wallet = $this->canteen->walletOf($studentIri);
            LedgerEntry::create(['subject' => Vocab::local($wallet), 'property' => 'amount', 'delta' => -$total, 'reason' => "Paid for receipt $code"]);

            $this->kb->refresh();

            return ['ok' => true, 'receipt' => $receipt->load('lines'), 'errors' => []];
        });
    }

    public function topUp(string $studentLocal, int $amount): ?string
    {
        $wallet = $this->canteen->walletOf(Vocab::ns($studentLocal));
        if (! $wallet || $amount <= 0) {
            return 'Choose a student with a wallet and a positive amount.';
        }
        LedgerEntry::create(['subject' => Vocab::local($wallet), 'property' => 'amount', 'delta' => $amount, 'reason' => 'Top-up']);
        $this->kb->refresh();

        return null;
    }

    public function restock(string $itemLocal, int $quantity): ?string
    {
        if (! $this->canteen->item(Vocab::ns($itemLocal)) || $quantity <= 0) {
            return 'Choose an item and a positive quantity.';
        }
        LedgerEntry::create(['subject' => $itemLocal, 'property' => 'stockQuantity', 'delta' => $quantity, 'reason' => 'Restock']);
        $this->kb->refresh();

        return null;
    }

    /** Back to the data in the ontology file: forget all receipts, top-ups and restocks. */
    public function reset(): void
    {
        DB::transaction(function () {
            Receipt::query()->delete();
            LedgerEntry::query()->delete();
        });
        $this->kb->refresh();
    }

    private function fail(array $errors): array
    {
        return ['ok' => false, 'receipt' => null, 'errors' => array_values(array_unique($errors))];
    }
}
