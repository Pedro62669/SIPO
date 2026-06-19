<?php

namespace Database\Factories;

use App\Models\Subunidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Senha atual usada pela factory.
     */
    protected static ?string $password;

    /**
     * Define o estado padrão do model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indica que o endereço de e-mail do model deve ficar sem verificação.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Usuário principal de uma secretaria (login por e-mail).
     */
    public function principal(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_principal' => true,
            'username' => null,
            'subunidade_id' => null,
        ]);
    }

    /**
     * Usuário de fundo (login por username, sem e-mail), preso a uma subunidade.
     */
    public function fundo(Subunidade $subunidade): static
    {
        return $this->state(fn (array $attributes) => [
            'is_principal' => false,
            'email' => null,
            'email_verified_at' => null,
            'username' => 'fundo.'.$subunidade->unidade_id.'.'.$subunidade->id,
            'unidade_id' => $subunidade->unidade_id,
            'subunidade_id' => $subunidade->id,
        ]);
    }
}
