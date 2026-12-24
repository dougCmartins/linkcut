<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import TextField from '@/components/ui/TextField.vue'
import type { ClientSuggestion } from './appointmentNew.model'

/** Client of the appointment: a search among known clients (2+ characters, with a delay) and the fields filled by hand. */
defineProps<{ suggestions: ClientSuggestion[]; isSearching: boolean }>()
const emit = defineEmits<{ search: [text: string]; pick: [client: ClientSuggestion] }>()
const name = defineModel<string>('name', { required: true })
const whatsapp = defineModel<string>('whatsapp', { required: true })
const email = defineModel<string>('email', { required: true })
const { t } = useI18n()

const MIN_SEARCH_LENGTH = 2
const SEARCH_DELAY_MS = 300
const searchText = ref('')
let timer: ReturnType<typeof setTimeout> | null = null

watch(searchText, (text) => {
  if (timer) clearTimeout(timer)
  const trimmed = text.trim()
  if (trimmed.length < MIN_SEARCH_LENGTH) return
  timer = setTimeout(() => emit('search', trimmed), SEARCH_DELAY_MS)
})

function pick(client: ClientSuggestion): void {
  name.value = client.name
  whatsapp.value = client.whatsapp
  email.value = client.email
  searchText.value = ''
  emit('pick', client)
}

onBeforeUnmount(() => {
  if (timer) clearTimeout(timer)
})
</script>

<template>
  <div class="grid gap-4">
    <TextField v-model="searchText" :label="t('appointmentNew.searchClient')" :maxlength="60" autocomplete="off" />
    <p v-if="isSearching" class="text-sm text-muted" role="status">{{ t('appointmentNew.searching') }}</p>
    <ul v-else-if="suggestions.length > 0 && searchText.trim().length >= MIN_SEARCH_LENGTH" class="grid gap-2">
      <li v-for="client in suggestions" :key="`${client.whatsapp}-${client.name}`">
        <button
          type="button"
          class="flex min-h-11 w-full flex-col justify-center rounded-card bg-surface px-4 py-2 text-left ring-1 ring-line shadow-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
          @click="pick(client)"
        >
          <span class="text-sm font-bold break-words">{{ client.name }}</span>
          <span class="text-xs text-muted">{{ client.whatsapp }}</span>
        </button>
      </li>
    </ul>
    <TextField v-model="name" :label="t('appointmentNew.clientName')" :maxlength="120" autocomplete="name" />
    <TextField v-model="whatsapp" :label="t('appointmentNew.clientWhatsapp')" type="tel" inputmode="tel" autocomplete="tel" />
    <TextField
      v-model="email"
      :label="t('appointmentNew.clientEmail')"
      :hint="t('appointmentNew.clientEmailHint')"
      type="email"
      inputmode="email"
      autocomplete="email"
    />
  </div>
</template>
