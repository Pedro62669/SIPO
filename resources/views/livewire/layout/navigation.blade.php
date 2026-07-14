<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Encerra a sessão do usuário atual na aplicação.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login'), navigate: true);
    }
}; ?>

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Menu de navegação principal -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Marca -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2">
                        <span class="inline-block h-7 w-1.5 rounded-sm bg-brand-primary"></span>
                        <span class="text-xl font-bold tracking-tight">
                            <span class="text-brand-primary">SI</span><span class="text-gray-800">PO</span>
                        </span>
                    </a>
                </div>

                <!-- Links de navegação -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @role('admin')
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" wire:navigate>
                            Painel
                        </x-nav-link>
                        <x-nav-link :href="route('admin.orcamento.novo')" :active="request()->routeIs('admin.orcamento.*')" wire:navigate>
                            Orçamentos
                        </x-nav-link>
                        <x-nav-link :href="route('admin.loas-recentes')" :active="request()->routeIs('admin.loas-recentes*')" wire:navigate>
                            LOAs Recentes
                        </x-nav-link>
                        <x-nav-link :href="route('admin.loa-historica.consultar')" :active="request()->routeIs('admin.loa-historica.*')" wire:navigate>
                            LOAs Antigos
                        </x-nav-link>
                        <x-nav-link :href="route('admin.relatorios')" :active="request()->routeIs('admin.relatorios')" wire:navigate>
                            Relatórios
                        </x-nav-link>
                        <x-nav-link :href="route('admin.usuarios')" :active="request()->routeIs('admin.usuarios')" wire:navigate>
                            Usuários
                        </x-nav-link>
                    @endrole
                    @role('obras')
                        <x-nav-link :href="route('obras.dashboard')" :active="request()->routeIs('obras.dashboard')" wire:navigate>
                            Painel de Obras
                        </x-nav-link>
                        <x-nav-link :href="route('obras.cortes')" :active="request()->routeIs('obras.cortes')" wire:navigate>
                            Cortes
                        </x-nav-link>
                    @endrole
                    @role('usuario')
                        <x-nav-link :href="route('usuario.dashboard')" :active="request()->routeIs('usuario.dashboard')" wire:navigate>
                            Painel
                        </x-nav-link>
                        <x-nav-link :href="route('usuario.loas-recentes')" :active="request()->routeIs('usuario.loas-recentes*', 'usuario.loa.*')" wire:navigate>
                            LOAs Recentes
                        </x-nav-link>
                        <x-nav-link :href="route('usuario.loa-historica')" :active="request()->routeIs('usuario.loa-historica*')" wire:navigate>
                            LOAs Antigos
                        </x-nav-link>
                        <x-nav-link :href="route('usuario.relatorios')" :active="request()->routeIs('usuario.relatorios')" wire:navigate>
                            Relatórios
                        </x-nav-link>
                    @endrole
                </div>
            </div>

            <!-- Menu suspenso de configurações -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Autenticação -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Botão do menu móvel -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Menu de navegação responsivo -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @role('admin')
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" wire:navigate>
                    Painel
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.orcamento.novo')" :active="request()->routeIs('admin.orcamento.*')" wire:navigate>
                    Orçamentos
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.loas-recentes')" :active="request()->routeIs('admin.loas-recentes*')" wire:navigate>
                    LOAs Recentes
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.loa-historica.consultar')" :active="request()->routeIs('admin.loa-historica.*')" wire:navigate>
                    LOAs Antigos
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.relatorios')" :active="request()->routeIs('admin.relatorios')" wire:navigate>
                    Relatórios
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.usuarios')" :active="request()->routeIs('admin.usuarios')" wire:navigate>
                    Usuários
                </x-responsive-nav-link>
            @endrole
            @role('obras')
                <x-responsive-nav-link :href="route('obras.dashboard')" :active="request()->routeIs('obras.dashboard')" wire:navigate>
                    Painel de Obras
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('obras.cortes')" :active="request()->routeIs('obras.cortes')" wire:navigate>
                    Cortes
                </x-responsive-nav-link>
            @endrole
            @role('usuario')
                <x-responsive-nav-link :href="route('usuario.dashboard')" :active="request()->routeIs('usuario.dashboard')" wire:navigate>
                    Painel
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('usuario.loas-recentes')" :active="request()->routeIs('usuario.loas-recentes*', 'usuario.loa.*')" wire:navigate>
                    LOAs Recentes
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('usuario.loa-historica')" :active="request()->routeIs('usuario.loa-historica*')" wire:navigate>
                    LOAs Antigos
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('usuario.relatorios')" :active="request()->routeIs('usuario.relatorios')" wire:navigate>
                    Relatórios
                </x-responsive-nav-link>
            @endrole
        </div>

        <!-- Opções responsivas de configurações -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Autenticação -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
