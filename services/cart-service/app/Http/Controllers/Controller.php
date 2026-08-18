<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\CartContext;

abstract class Controller
{
    protected function contextFromRequest(\Illuminate\Http\Request $request): CartContext
    {
        /** @var CartContext $context */
        $context = $request->attributes->get('cart_context');

        return $context;
    }
}
