<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/components/ui/BaseButton.vue'
import SelectField from '@/components/ui/SelectField.vue'
import { fetchProducts } from '@/Domain/Catalog/catalog.api'
import type { CatalogProduct } from '@/Domain/Catalog/catalog.model'
import { LoadStatus } from '@/types/loadStatus'
import { formatBRL } from '@/utils/currency'

/** Picks an active product of the catalog to put on the tab. */
defineProps<{ disabled: boolean }>()
const emit = defineEmits<{ add: [productId: number] }>()
const { t } = useI18n()

const products = ref<CatalogProduct[]>([])
const status = ref<LoadStatus>(LoadStatus.Loading)
const selected = ref('')

/** The price comes null to who may not see prices. */
const priceOf = (product: CatalogProduct) =>
  product.priceInCents === null ? t('sales.hiddenValue') : formatBRL(product.priceInCents)

const options = computed(() =>
  products.value.map((product) => ({
    value: String(product.id),
    label: t('sales.tab.productOption', { name: product.name, price: priceOf(product) }),
  })),
)

async function load(): Promise<void> {
  status.value = LoadStatus.Loading
  try {
    products.value = (await fetchProducts()).filter((product) => product.isActive)
    status.value = LoadStatus.Ready
  } catch {
    status.value = LoadStatus.Failed
  }
}

function add(): void {
  if (selected.value) emit('add', Number(selected.value))
}

onMounted(() => void load())
</script>

<template>
  <div v-if="status === LoadStatus.Failed" class="grid justify-items-start gap-2">
    <p class="text-sm text-danger" role="alert">{{ t('sales.tab.productsFailed') }}</p>
    <BaseButton variant="secondary" size="lg" @click="load">{{ t('sales.tab.retry') }}</BaseButton>
  </div>
  <p v-else-if="status === LoadStatus.Ready && !options.length" class="text-sm text-muted">{{ t('sales.tab.noProducts') }}</p>
  <div v-else-if="status === LoadStatus.Ready" class="grid grid-cols-1 gap-3">
    <SelectField
      v-model="selected"
      :label="t('sales.tab.product')"
      :placeholder="t('sales.tab.productPlaceholder')"
      :options="options"
    />
    <BaseButton variant="secondary" size="lg" block :disabled="disabled || !selected" @click="add">
      {{ t('sales.tab.addProduct') }}
    </BaseButton>
  </div>
  <div v-else role="status" aria-busy="true">
    <span class="sr-only">{{ t('sales.tab.loadingProducts') }}</span>
    <div class="h-28 animate-pulse rounded-card bg-surface ring-1 ring-line" aria-hidden="true" />
  </div>
</template>
