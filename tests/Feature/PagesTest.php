<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_loads(): void
    {
        foreach (['home', 'menu', 'advisor', 'ontology', 'orders', 'manage'] as $route) {
            $this->get(route($route))->assertOk();
        }
        foreach (['Nasi_Rames' => 'Nasi rames', 'Food' => 'Food', 'canOrder' => 'can order', 'Sari' => 'Sari', 'Wallet_Sari' => "Sari's wallet", 'Main_Canteen' => 'Campus main canteen'] as $name => $label) {
            $this->get(route('ontology.show', $name))->assertOk()->assertSee($label);
        }
        $this->get(route('ontology.show', 'DoesNotExist'))->assertNotFound();
    }

    public function test_removed_screens_are_gone(): void
    {
        foreach (['rules', 'query', 'consistency', 'explain'] as $path) {
            $this->get('/' . $path)->assertNotFound();
        }
    }

    public function test_menu_shows_status_and_reasons_for_the_chosen_student(): void
    {
        $this->get(route('menu'))->assertOk()->assertSee('Only 4 left')->assertSee('Es campur is sold out')->assertSee('Andi can order');

        $this->post(route('acting-as'), ['student' => 'Citra']);
        $this->get(route('menu'))->assertSee('Citra has')->assertSee('costs Rp 11.000');
    }

    public function test_advisor_suggests_meals_within_the_budget(): void
    {
        $this->get(route('advisor', ['budget' => 30000]))->assertOk()->assertSee('Sate ayam')->assertDontSee('Nasi rames +');
        $this->post(route('acting-as'), ['student' => 'Citra']);
        $this->get(route('advisor'))->assertOk()->assertSee('No food and drink fit');
    }

    public function test_a_broken_ontology_file_gives_a_readable_error_page(): void
    {
        $bad = tempnam(sys_get_temp_dir(), 'rdf');
        file_put_contents($bad, '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"><oops></rdf:RDF>');
        config(['knowledge.ontology' => $bad]);
        app()->forgetInstance(\App\Knowledge\KnowledgeBase::class);
        app()->forgetInstance(\App\Services\Canteen::class);

        $this->get(route('home'))->assertStatus(500)->assertSee('could not be loaded')->assertSee('not valid XML');
        unlink($bad);
    }
}
