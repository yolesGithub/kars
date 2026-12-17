<?php

namespace App\Services;

use App\Knowledge\StateOverlay;
use App\Knowledge\Term;
use App\Knowledge\Triple;
use App\Knowledge\TripleStore;
use App\Knowledge\Vocab;
use App\Models\LedgerEntry;
use App\Models\Receipt;

/** Turns the rows of the database into triples: current stock, current wallet balances and receipts. */
class DatabaseStateOverlay implements StateOverlay
{
    public function apply(TripleStore $store): void
    {
        $this->applyLedger($store);
        $this->applyReceipts($store);
    }

    private function applyLedger(TripleStore $store): void
    {
        $sums = LedgerEntry::query()
            ->selectRaw('subject, property, SUM(delta) as total')
            ->groupBy('subject', 'property')
            ->get();

        foreach ($sums as $row) {
            $subject = Term::iri(Vocab::ns($row->subject));
            $predicate = Term::iri(Vocab::ns($row->property));
            $base = 0;
            foreach ($store->match($subject, $predicate) as $old) {
                $base = $old->o->isNumeric() ? $old->o->number() : 0;
                $store->remove($old);
            }
            $store->add(new Triple($subject, $predicate, Term::literal((int) ($base + $row->total))), 'ledger');
        }
    }

    private function applyReceipts(TripleStore $store): void
    {
        foreach (Receipt::with('lines')->orderBy('id')->get() as $receipt) {
            $r = Term::iri(Vocab::ns('Receipt_' . $receipt->code));
            $add = fn (string $p, Term $o) => $store->add(new Triple($r, Term::iri($p), $o), 'receipt');

            $add(Vocab::TYPE, Term::iri(Vocab::ns('Receipt')));
            $add(Vocab::TYPE, Term::iri(Vocab::OWL . 'NamedIndividual'));
            $add(Vocab::LABEL, Term::literal('Receipt ' . $receipt->code));
            $add(Vocab::ns('ReceiptID'), Term::literal($receipt->code));
            $add(Vocab::ns('forStudent'), Term::iri(Vocab::ns($receipt->student)));
            $add(Vocab::ns('servedBy'), Term::iri(Vocab::ns($receipt->staff)));
            $add(Vocab::ns('totalAmount'), Term::literal((int) $receipt->total));
            $add(Vocab::ns('issuedAt'), Term::literal($receipt->created_at->toIso8601String(), Vocab::XSD . 'dateTime'));
            foreach ($receipt->lines as $line) {
                $add(Vocab::ns('includesItem'), Term::iri(Vocab::ns($line->item)));
            }
        }
    }
}
