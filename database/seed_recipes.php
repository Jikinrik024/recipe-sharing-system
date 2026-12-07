<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$pdo = require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/helpers/database.php';
$adminId = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
if ($adminId === false) {
    throw new RuntimeException('An admin account is required to seed sample recipes.');
}

$recipes = [
    [
        'title' => 'Chicken Teriyaki',
        'taste' => 'sweet',
        'description' => 'Pan-seared chicken glazed with a savory-sweet soy, mirin, and ginger sauce.',
        'category' => 'Dinner',
        'cuisine' => 'Japanese',
        'prep_time' => 15,
        'cook_time' => 15,
        'servings' => 2,
        'difficulty' => 'easy',
        'ingredients' => [
            ['450', 'g', 'Boneless chicken thighs'],
            ['2', 'tbsp', 'Soy sauce'],
            ['2', 'tbsp', 'Mirin'],
            ['1', 'tbsp', 'Sake'],
            ['1', 'tbsp', 'Sugar'],
            ['1', 'tsp', 'Fresh grated ginger'],
            ['1', 'tsp', 'Neutral oil'],
            ['2', 'cups', 'Cooked rice'],
        ],
        'steps' => [
            'Stir together the soy sauce, mirin, sake, sugar, and ginger.',
            'Pat the chicken dry. Heat the oil in a skillet and cook the chicken until browned on both sides and cooked through.',
            'Pour in the sauce and simmer, turning the chicken, until glossy and thickened.',
            'Slice the chicken and serve over rice with the pan sauce.',
        ],
    ],
    [
        'title' => 'Tofu and Wakame Miso Soup',
        'taste' => 'savory',
        'description' => 'A light Japanese soup with tofu, seaweed, mushrooms, and a mellow miso broth.',
        'category' => 'Lunch',
        'cuisine' => 'Japanese',
        'prep_time' => 10,
        'cook_time' => 15,
        'servings' => 4,
        'difficulty' => 'easy',
        'ingredients' => [
            ['4', 'cups', 'Dashi stock'],
            ['200', 'g', 'Soft tofu, cubed'],
            ['1', 'tbsp', 'Dried wakame'],
            ['100', 'g', 'Shiitake mushrooms, sliced'],
            ['3', 'tbsp', 'White miso'],
            ['2', 'stalks', 'Green onions, sliced'],
        ],
        'steps' => [
            'Soak the dried wakame in cool water until softened, then drain.',
            'Bring the dashi to a gentle simmer. Add the mushrooms and cook until tender.',
            'Add the tofu and wakame and warm through without breaking up the tofu.',
            'Turn off the heat. Whisk the miso with a little hot broth, stir it back into the pot, and finish with green onions.',
        ],
    ],
    [
        'title' => 'Chicken Katsu Curry',
        'taste' => 'savory',
        'description' => 'Crisp panko chicken served with a mild Japanese-style vegetable curry and rice.',
        'category' => 'Dinner',
        'cuisine' => 'Japanese',
        'prep_time' => 20,
        'cook_time' => 30,
        'servings' => 2,
        'difficulty' => 'medium',
        'ingredients' => [
            ['2', 'pieces', 'Chicken breasts'],
            ['1/2', 'cup', 'All-purpose flour'],
            ['1', 'large', 'Egg, beaten'],
            ['1', 'cup', 'Panko breadcrumbs'],
            ['2', 'tbsp', 'Neutral oil'],
            ['1', 'small', 'Onion, diced'],
            ['1', 'medium', 'Carrot, diced'],
            ['2', 'cups', 'Chicken stock'],
            ['70', 'g', 'Japanese curry roux'],
            ['2', 'cups', 'Cooked rice'],
        ],
        'steps' => [
            'Simmer the onion and carrot in the chicken stock until tender. Stir in the curry roux until the sauce is smooth and thick.',
            'Flatten the chicken breasts to an even thickness. Coat each piece in flour, egg, then panko.',
            'Shallow-fry the chicken in the oil, turning once, until crisp and cooked through.',
            'Slice the chicken and serve beside rice with the curry sauce.',
        ],
    ],
    [
        'title' => 'Beef and Vegetable Bibimbap',
        'taste' => 'spicy',
        'description' => 'A Korean rice bowl layered with seasoned vegetables, beef, egg, and gochujang.',
        'category' => 'Dinner',
        'cuisine' => 'Korean',
        'prep_time' => 20,
        'cook_time' => 20,
        'servings' => 2,
        'difficulty' => 'medium',
        'ingredients' => [
            ['3', 'cups', 'Cooked rice'],
            ['200', 'g', 'Beef strips'],
            ['1', 'medium', 'Carrot, cut into matchsticks'],
            ['1', 'small', 'Zucchini, cut into matchsticks'],
            ['100', 'g', 'Spinach'],
            ['150', 'g', 'Bean sprouts'],
            ['2', 'large', 'Eggs'],
            ['2', 'tbsp', 'Gochujang'],
            ['1', 'tbsp', 'Soy sauce'],
            ['1', 'tbsp', 'Sesame oil'],
            ['1', 'clove', 'Garlic, minced'],
            ['1', 'tbsp', 'Neutral oil'],
            ['1', 'tbsp', 'Sesame seeds'],
        ],
        'steps' => [
            'Season the beef with the soy sauce and garlic, then cook in a hot skillet until browned and cooked through.',
            'Cook the carrot, zucchini, spinach, and bean sprouts separately in the skillet until just tender.',
            'Fry the eggs to your preferred doneness. Stir the sesame oil into the gochujang.',
            'Divide the rice between bowls. Arrange the beef and vegetables over the rice, add an egg, and serve with the gochujang sauce and sesame seeds.',
        ],
    ],
    [
        'title' => 'Kimchi Fried Rice',
        'taste' => 'spicy',
        'description' => 'A quick Korean skillet meal of rice tossed with tangy kimchi and topped with a fried egg.',
        'category' => 'Lunch',
        'cuisine' => 'Korean',
        'prep_time' => 10,
        'cook_time' => 10,
        'servings' => 2,
        'difficulty' => 'easy',
        'ingredients' => [
            ['3', 'cups', 'Cooked rice'],
            ['1', 'cup', 'Kimchi, chopped'],
            ['2', 'tbsp', 'Kimchi juice'],
            ['1', 'tbsp', 'Gochujang'],
            ['1', 'tbsp', 'Soy sauce'],
            ['2', 'stalks', 'Green onions, sliced'],
            ['1', 'tbsp', 'Neutral oil'],
            ['1', 'tsp', 'Sesame oil'],
            ['2', 'large', 'Eggs'],
            ['1', 'tbsp', 'Sesame seeds'],
        ],
        'steps' => [
            'Heat the neutral oil in a skillet. Cook the kimchi and half the green onions for a few minutes.',
            'Stir together the kimchi juice, gochujang, and soy sauce, then add the mixture and rice to the skillet.',
            'Stir-fry until the rice is hot and evenly coated. Finish with sesame oil.',
            'Fry the eggs separately and serve on top of the rice with sesame seeds and the remaining green onions.',
        ],
    ],
    [
        'title' => 'Shrimp Pad Thai',
        'taste' => 'sour',
        'description' => 'Stir-fried rice noodles with shrimp, tofu, tamarind, crunchy sprouts, and peanuts.',
        'category' => 'Dinner',
        'cuisine' => 'Thai',
        'prep_time' => 20,
        'cook_time' => 15,
        'servings' => 2,
        'difficulty' => 'medium',
        'ingredients' => [
            ['200', 'g', 'Dried rice noodles'],
            ['200', 'g', 'Shrimp, peeled and deveined'],
            ['150', 'g', 'Firm tofu, cubed'],
            ['2', 'large', 'Eggs'],
            ['2', 'tbsp', 'Tamarind paste'],
            ['1 1/2', 'tbsp', 'Fish sauce'],
            ['1', 'tbsp', 'Sugar'],
            ['2', 'cloves', 'Garlic, minced'],
            ['1', 'small', 'Shallot, sliced'],
            ['2', 'cups', 'Bean sprouts'],
            ['1/4', 'cup', 'Roasted peanuts, crushed'],
            ['2', 'tbsp', 'Neutral oil'],
            ['1', 'whole', 'Lime, cut into wedges'],
        ],
        'steps' => [
            'Soak the noodles in warm water until pliable, then drain. Mix the tamarind, fish sauce, and sugar.',
            'Heat the oil in a wok or large skillet. Cook the shallot, garlic, tofu, and shrimp until the shrimp are pink and cooked through.',
            'Push the ingredients to one side and scramble the eggs. Add the noodles and sauce, tossing until the noodles are tender and coated.',
            'Fold in half the bean sprouts. Serve with peanuts, the remaining sprouts, and lime wedges.',
        ],
    ],
    [
        'title' => 'Thai Green Curry Chicken',
        'taste' => 'spicy',
        'description' => 'Chicken and eggplant simmered in coconut milk with fragrant green curry paste and basil.',
        'category' => 'Dinner',
        'cuisine' => 'Thai',
        'prep_time' => 15,
        'cook_time' => 25,
        'servings' => 4,
        'difficulty' => 'easy',
        'ingredients' => [
            ['450', 'g', 'Chicken thighs, sliced'],
            ['2', 'tbsp', 'Green curry paste'],
            ['400', 'ml', 'Coconut milk'],
            ['200', 'g', 'Thai eggplant, quartered'],
            ['1', 'tbsp', 'Fish sauce'],
            ['1', 'tsp', 'Sugar'],
            ['2', 'leaves', 'Kaffir lime leaves'],
            ['1', 'cup', 'Thai basil leaves'],
            ['3', 'cups', 'Cooked jasmine rice'],
        ],
        'steps' => [
            'Spoon a little thick coconut cream from the can into a pot and warm it with the green curry paste until fragrant.',
            'Add the chicken and stir to coat. Pour in the remaining coconut milk and bring to a gentle simmer.',
            'Add the eggplant and lime leaves. Simmer until the eggplant is tender and the chicken is cooked through.',
            'Season with fish sauce and sugar. Stir in the basil and serve with jasmine rice.',
        ],
    ],
    [
        'title' => 'Chicken Tikka Masala',
        'taste' => 'savory',
        'description' => 'Spiced chicken simmered in a tomato and cream sauce, served with basmati rice.',
        'category' => 'Dinner',
        'cuisine' => 'Indian',
        'prep_time' => 20,
        'cook_time' => 30,
        'servings' => 4,
        'difficulty' => 'medium',
        'ingredients' => [
            ['500', 'g', 'Boneless chicken thighs, cubed'],
            ['1/2', 'cup', 'Plain yogurt'],
            ['1', 'tsp', 'Garam masala'],
            ['1', 'tsp', 'Paprika'],
            ['1/2', 'tsp', 'Ground cumin'],
            ['1', 'tbsp', 'Neutral oil'],
            ['1', 'medium', 'Onion, diced'],
            ['3', 'cloves', 'Garlic, minced'],
            ['1', 'tbsp', 'Fresh grated ginger'],
            ['400', 'g', 'Chopped tomatoes'],
            ['1/2', 'cup', 'Cream'],
            ['3', 'cups', 'Cooked basmati rice'],
        ],
        'steps' => [
            'Toss the chicken with the yogurt, garam masala, paprika, and cumin. Leave to marinate while preparing the sauce.',
            'Heat the oil in a pan and brown the chicken in batches until cooked through. Transfer to a plate.',
            'Cook the onion until soft. Add the garlic and ginger, then stir in the tomatoes and simmer until thickened.',
            'Stir in the cream and chicken. Simmer gently until hot, then serve with basmati rice.',
        ],
    ],
    [
        'title' => 'Vietnamese Beef Pho',
        'taste' => 'savory',
        'description' => 'Rice noodles and thin beef in a fragrant broth with ginger, star anise, lime, and herbs.',
        'category' => 'Dinner',
        'cuisine' => 'Vietnamese',
        'prep_time' => 15,
        'cook_time' => 45,
        'servings' => 4,
        'difficulty' => 'medium',
        'ingredients' => [
            ['1.5', 'liters', 'Beef broth'],
            ['1', 'medium', 'Onion, halved'],
            ['5', 'cm', 'Fresh ginger, sliced'],
            ['2', 'whole', 'Star anise'],
            ['1', 'stick', 'Cinnamon'],
            ['2', 'tbsp', 'Fish sauce'],
            ['300', 'g', 'Rice noodles'],
            ['300', 'g', 'Beef sirloin, thinly sliced'],
            ['2', 'cups', 'Bean sprouts'],
            ['1', 'cup', 'Thai basil leaves'],
            ['1', 'whole', 'Lime, cut into wedges'],
        ],
        'steps' => [
            'Char the onion and ginger in a dry pan until lightly blackened in spots.',
            'Simmer the broth with the onion, ginger, star anise, cinnamon, and fish sauce for 30 minutes. Strain the broth.',
            'Cook the rice noodles according to their package directions and divide them among bowls.',
            'Add the thin beef slices to the boiling broth and simmer until cooked. Pour the broth and beef over the noodles and serve with sprouts, basil, and lime.',
        ],
    ],
    [
        'title' => 'Indonesian Nasi Goreng',
        'taste' => 'savory',
        'description' => 'Smoky Indonesian-style fried rice seasoned with sweet soy, chili, and aromatics.',
        'category' => 'Dinner',
        'cuisine' => 'Indonesian',
        'prep_time' => 15,
        'cook_time' => 15,
        'servings' => 2,
        'difficulty' => 'easy',
        'ingredients' => [
            ['3', 'cups', 'Cold cooked rice'],
            ['250', 'g', 'Chicken breast, diced'],
            ['2', 'large', 'Eggs'],
            ['2', 'small', 'Shallots, sliced'],
            ['2', 'cloves', 'Garlic, minced'],
            ['2', 'tbsp', 'Kecap manis'],
            ['1', 'tbsp', 'Soy sauce'],
            ['1', 'tsp', 'Sambal oelek'],
            ['2', 'tbsp', 'Neutral oil'],
            ['2', 'stalks', 'Green onions, sliced'],
            ['1/2', 'whole', 'Cucumber, sliced'],
        ],
        'steps' => [
            'Heat half the oil in a wok or large skillet. Scramble the eggs until just set, then transfer to a plate.',
            'Add the remaining oil. Cook the shallots and garlic until fragrant, then add the chicken and cook through.',
            'Add the rice, kecap manis, soy sauce, and sambal. Stir-fry until hot and evenly colored.',
            'Fold in the egg and green onions. Serve with cucumber on the side.',
        ],
    ],
];

$pdo->beginTransaction();
try {
    $findCuisine = $pdo->prepare('SELECT id FROM cuisines WHERE name = ?');
    $insertCuisine = $pdo->prepare('INSERT INTO cuisines (name) VALUES (?)');
    $findCategory = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
    $findRecipe = $pdo->prepare('SELECT id FROM recipes WHERE user_id = ? AND title = ?');
    $backfillTaste = $pdo->prepare('UPDATE recipes SET taste = ? WHERE id = ? AND taste IS NULL');
    $insertIngredient = $pdo->prepare(
        'INSERT INTO recipe_ingredients (recipe_id, name, quantity, unit) VALUES (?, ?, ?, ?)'
    );
    $insertStep = $pdo->prepare(
        'INSERT INTO recipe_steps (recipe_id, step_number, instruction) VALUES (?, ?, ?)'
    );

    $added = 0;
    foreach ($recipes as $recipe) {
        $findRecipe->execute([$adminId, $recipe['title']]);
        $existingId = $findRecipe->fetchColumn();
        if ($existingId) {
            $backfillTaste->execute([$recipe['taste'], $existingId]);
            continue;
        }

        $findCuisine->execute([$recipe['cuisine']]);
        $cuisineId = $findCuisine->fetchColumn();
        if ($cuisineId === false) {
            $insertCuisine->execute([$recipe['cuisine']]);
            $findCuisine->execute([$recipe['cuisine']]);
            $cuisineId = $findCuisine->fetchColumn();
        }
        $findCategory->execute([$recipe['category']]);
        $categoryId = $findCategory->fetchColumn();
        if ($cuisineId === false || $categoryId === false) {
            throw new RuntimeException('A recipe cuisine or category is missing from the database.');
        }

        $recipeId = insert_and_get_id(
            $pdo,
            "INSERT INTO recipes (user_id, title, description, category_id, cuisine_id, prep_time, cook_time, servings, difficulty, taste, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')",
            [
                $adminId,
                $recipe['title'],
                $recipe['description'],
                $categoryId,
                $cuisineId,
                $recipe['prep_time'],
                $recipe['cook_time'],
                $recipe['servings'],
                $recipe['difficulty'],
                $recipe['taste'],
            ]
        );

        foreach ($recipe['ingredients'] as [$quantity, $unit, $name]) {
            $insertIngredient->execute([$recipeId, $name, $quantity, $unit]);
        }
        foreach ($recipe['steps'] as $index => $instruction) {
            $insertStep->execute([$recipeId, $index + 1, $instruction]);
        }
        $added++;
    }

    $pdo->commit();
    echo $added, " sample recipes added.", PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $exception;
}
