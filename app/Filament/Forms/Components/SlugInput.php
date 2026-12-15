<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;

class SlugInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->live(onBlur: true)
            ->afterStateUpdated(function ($state, callable $set, callable $get): void {
                if (blank($get('slug'))) {
                    $set('slug', Str::slug((string) $state));
                }
            });
    }
}
