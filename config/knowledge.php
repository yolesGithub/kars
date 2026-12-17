<?php

return [
    // The OWL ontology (RDF/XML). Open it in Protégé to browse or edit it, save as RDF/XML and reload the page.
    'ontology' => resource_path('knowledge/canteen.rdf'),

    // Forward-chaining rules that run on top of the ontology.
    'rules' => resource_path('knowledge/rules.rules'),

    // Largest quantity of one item in a single order.
    'max_quantity_per_item' => 5,
];
