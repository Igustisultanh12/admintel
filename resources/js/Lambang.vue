<script setup>
// Logo yang diatur admin, atau lambang bawaan.
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <img v-if="page.props.logo" :src="page.props.logo" alt="" class="!h-11 !w-auto max-w-28 object-contain" />
    <svg v-else viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16 2 28 7v9c0 7-5 11.6-12 14C9 27.6 4 23 4 16V7z" fill="#0b5d7e" />
        <path d="M9 17.5c2.3-2 4.7-2 7 0s4.7 2 7 0M9 12.5c2.3-2 4.7-2 7 0s4.7 2 7 0" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" />
    </svg>
</template>
