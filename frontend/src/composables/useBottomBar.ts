import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const mountedBars = ref(0)

/** True while a bar owns the bottom of the screen (e.g. the SaveBar): the panel menu gives way. */
export const isBottomBarTaken = computed(() => mountedBars.value > 0)

/** Claims the bottom of the screen for as long as the calling component is mounted. */
export function useBottomBar(): void {
  onMounted(() => mountedBars.value++)
  onBeforeUnmount(() => mountedBars.value--)
}
