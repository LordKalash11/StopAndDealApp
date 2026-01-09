<?php

return [
    'categories' => [
        'livres' => 'Livres & Manuels',
        'tech' => 'High-tech',
        'deco' => 'Décoration',
        'vetements' => 'Vêtements',
        'autres' => 'Autres',
    ],
    
    'conditions' => [
        'new' => 'Neuf',
        'like_new' => 'Comme neuf',
        'good' => 'Bon état',
        'fair' => 'État correct',
        'poor' => 'Usagé',
    ],
    
    'max_images' => env('MAX_LISTING_IMAGES', 5),
    'locker_code_length' => 4,
    'listing_expiration_days' => env('LISTING_EXPIRATION_DAYS', 60),
    'max_active_listings_per_user' => env('MAX_ACTIVE_LISTINGS_PER_USER', 20),
];