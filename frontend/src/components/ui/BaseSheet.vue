<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue'
import { useI18n } from 'vue-i18n'

/**
 * Bottom-sheet shell: dialog chrome (overlay, handle, titled header, close, focus trap,
 * Esc, body scroll lock, safe-area). Content goes in the default slot. Does not migrate
 * existing sheets (ShareSheet, ReassignSheet, …).
 */
defineProps<{ title: string }>()
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()

const titleId = useId()
const dialog = ref<HTMLElement | null>(null)
let opener: HTMLElement | null = null
let previousOverflow = ''

const FOCUSABLE =
  'a[href],button:not([disabled]),textarea:not([disabled]),input:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])'

function focusables(): HTMLElement[] {
  if (!dialog.value) return []
  return Array.from(dialog.value.querySelectorAll<HTMLElement>(FOCUSABLE)).filter(
    (el) => !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true',
  )
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    event.stopPropagation()
    emit('close')
    return
  }
  if (event.key !== 'Tab' || !dialog.value) return

  const items = focusables()
  if (items.length === 0) {
    event.preventDefault()
    dialog.value.focus()
    return
  }

  const first = items[0]!
  const last = items[items.length - 1]!
  const active = document.activeElement as HTMLElement | null

  if (event.shiftKey) {
    if (active === first || active === dialog.value) {
      event.preventDefault()
      last.focus()
    }
    return
  }

  if (active === last) {
    event.preventDefault()
    first.focus()
  }
}

function unlockBody(): void {
  document.body.style.overflow = previousOverflow
}

function restoreFocus(): void {
  opener?.focus()
  opener = null
}

onMounted(async () => {
  opener = document.activeElement instanceof HTMLElement ? document.activeElement : null
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  window.addEventListener('keydown', onKeydown, true)
  await nextTick()
  dialog.value?.focus()
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown, true)
  unlockBody()
  restoreFocus()
})
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" aria-hidden="true" @click="emit('close')" />
    <section
      ref="dialog"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="titleId"
      tabindex="-1"
      class="relative w-full max-w-md rounded-t-[28px] bg-page px-5 pt-3 shadow-float ring-1 ring-line outline-none sm:rounded-[28px] sm:pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]"
    >
      <span class="mx-auto mb-3 block h-1.5 w-12 rounded-full bg-line sm:hidden" aria-hidden="true" />
      <header class="flex items-center justify-between">
        <h2 :id="titleId" class="text-xl">{{ title }}</h2>
        <button
          type="button"
          :aria-label="t('share.close')"
          class="flex size-10 items-center justify-center rounded-full bg-surface ring-1 ring-line shadow-soft"
          @click="emit('close')"
        >
          <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12" />
          </svg>
        </button>
      </header>
      <div class="mt-4">
        <slot />
      </div>
    </section>
  </div>
</template>
