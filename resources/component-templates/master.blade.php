<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-dashed-core::frontend.head/>
    {{--    <x-dashed-ecommerce-core::frontend.head/>--}}

    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    />

    @stack('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.css" />

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Lato:wght@200..800&display=swap"
        rel="stylesheet"
    >
    <link href="https://fonts.googleapis.com/css2?family=Rubik:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @vite(['resources/css/app.css'])
    @vite(['resources/js/app.js'])

    @filamentStyles
    @stack('scripts')
</head>

<body class="font-sans antialiased min-h-dvh text-gray-800 bg-primary-100/10">
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-gray-900 focus:ring-2 focus:ring-primary-500">{{ Translation::get('skip-to-content', 'navbar', 'Naar de inhoud') }}</a>
<x-dashed-core::frontend.body-extend/>
{{--<livewire:cart.cart-popup/>--}}
{{--<x-cart.added-to-cart-popup />--}}
<x-dashed-ecommerce-core::frontend.body-extend/>


{{--<div--}}
{{--        x-data--}}
{{--        x-intersect:enter="$store.top = true"--}}
{{--        x-intersect:leave="$store.top = false"--}}
{{--></div>--}}

<x-dashed-core::global-blocks name="before-navbar"/>
<x-navbar />
<x-dashed-core::global-blocks name="after-navbar"/>
<x-blocks.breadcrumbs/>

<main id="main-content" tabindex="-1" class="grow focus:outline-none">
    {{ $slot }}
</main>

<x-dashed-core::global-blocks name="before-footer"/>
<x-footer />
<x-dashed-core::global-blocks name="after-footer"/>
@livewire('notifications')
@filamentScripts
{{--<x-livewire-range-slider::scripts />--}}
@stack('bottom-scripts')
</body>
</html>
