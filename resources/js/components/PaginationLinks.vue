<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
}>();
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap gap-1">
        <template v-for="(link, index) in links" :key="index">
            <span
                v-if="!link.url"
                class="rounded border px-2 py-0.5 text-xs text-muted-foreground"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                class="rounded border px-2 py-0.5 text-xs"
                :class="
                    link.active
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                "
                v-html="link.label"
            />
        </template>
    </nav>
</template>
