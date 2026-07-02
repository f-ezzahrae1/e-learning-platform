<?php
// Images par défaut pour les catégories
$default_images = [
    'programmation' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3',
    'design' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71',
    'marketing' => 'https://images.unsplash.com/photo-1557426272-fc759fdf7a8d',
    'business' => 'https://images.unsplash.com/photo-1507679799987-c73779587ccf',
    'langues' => 'https://images.unsplash.com/photo-1546410531-bb4caa6b424d',
    'musique' => 'https://images.unsplash.com/photo-1511379938547-c1f69419868d',
    'photographie' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32',
    'développement-personnel' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f',
    'cuisine' => 'https://images.unsplash.com/photo-1556910103-1c02745aae4d',
    'intelligence-artificielle' => 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5'
];

/**
 * Obtenir l'URL de l'image pour un cours
 */
function get_course_image($course) {
    global $default_images;
    
    // Si le cours a une image personnalisée
    if (!empty($course['image_path']) && !str_contains($course['image_path'], 'default.jpg')) {
        return $course['image_path'];
    }
    
    // Sinon, utiliser l'image par défaut de la catégorie
    $category_slug = strtolower(str_replace(' ', '-', $course['category_name']));
    
    if (isset($default_images[$category_slug])) {
        return $default_images[$category_slug];
    }
    
    // Image par défaut si aucune correspondance
    return 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3';
}

/**
 * Générer une couleur de badge pour une catégorie
 */
function get_category_color($category_name) {
    $colors = [
        'programmation' => 'primary',
        'design' => 'success',
        'marketing' => 'danger',
        'business' => 'warning',
        'langues' => 'info',
        'musique' => 'secondary',
        'photographie' => 'dark',
        'développement-personnel' => 'purple'
    ];
    
    $category_slug = strtolower(str_replace(' ', '-', $category_name));
    return isset($colors[$category_slug]) ? $colors[$category_slug] : 'primary';
}
