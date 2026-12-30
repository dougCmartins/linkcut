<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'

/** Stands in for the tab screen (TabView, task T9), so a new sale has somewhere to go. */
const { t } = useI18n()
</script>

<template>
  <main class="mx-auto w-full max-w-2xl px-4 pt-6 pb-28">
    <h1 class="text-2xl leading-tight">{{ t('sales.placeholder.title') }}</h1>
    <p class="mt-4 text-sm text-muted">{{ t('sales.placeholder.text') }}</p>
    <BaseButton class="mt-4" variant="secondary" size="lg" to="/painel">{{ t('sales.back') }}</BaseButton>
  </main>
</template>
