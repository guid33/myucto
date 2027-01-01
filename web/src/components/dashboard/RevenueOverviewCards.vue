<script setup lang="ts">
/** Souhrn obratu v CZK a graf obratu po letech. Dvě položky mřížky sekce vystavených faktur na Přehledu. */
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import type { DashboardOverview } from '@/api/dashboard'
import { formatMoneyWhole } from '@/composables/useFormat'
import MonthlyRevenueChart from '@/components/charts/MonthlyRevenueChart.vue'

const props = defineProps<{
  summary: DashboardOverview
  currentYear: number
  prevYearLabel: string
  singleCurrency: boolean
}>()
const { t } = useI18n()
const router = useRouter()

/** Obrat po letech přes všechny měny v CZK, vzestupně. Letošek je vidět i bez dokladů. */
const revenueByYear = computed(() => {
  const years = new Map<number, { year: number; total: number; invoiceCount: number }>()
  for (const r of props.summary.revenue_by_year ?? []) {
    const row = years.get(r.year) ?? { year: r.year, total: 0, invoiceCount: 0 }
    row.total += r.total_czk
    row.invoiceCount += r.invoice_count
    years.set(r.year, row)
  }
  if (years.size && !years.has(props.currentYear)) years.set(props.currentYear, { year: props.currentYear, total: 0, invoiceCount: 0 })
  return [...years.values()].sort((a, b) => a.year - b.year)
})
const totalCzk = computed(() => {
  const total = props.summary.kpi.total_czk
  return total && total.currency_count > 1 ? total : null
})
</script>

<template>
  <!-- Souhrn přes všechny měny v CZK (jen u víc měn, jinak by zdvojil kartu měny) -->
  <div v-if="totalCzk" data-test="revenue-total-czk"
    @click="router.push({ path: '/invoices', query: { year: String(summary.year) } })"
    class="bg-surface-raised border border-primary-200 rounded-xl p-6 shadow-md cursor-pointer hover:border-primary-300 hover:shadow-lg transition md:col-span-2">
    <div class="text-[11px] uppercase tracking-[0.14em] font-semibold text-neutral-500 mb-2">{{ t('dashboard.revenue_total_czk', { year: summary.year }) }}</div>
    <div class="font-mono text-[length:clamp(1.7rem,7.5vw,2.5rem)] font-semibold tracking-tight leading-[1.1] text-neutral-900 tabular-nums">{{ formatMoneyWhole(totalCzk.this_year, 'CZK') }}</div>
    <div v-if="totalCzk.change_pct !== null" class="mt-2.5">
      <span class="inline-flex items-center gap-1 h-6 px-2 rounded-full text-xs font-semibold tabular-nums"
        :class="totalCzk.change_pct >= 0 ? 'bg-success-50 text-success-600' : 'bg-danger-50 text-danger-600'">
        {{ totalCzk.change_pct >= 0 ? '▲' : '▼' }} {{ Math.abs(totalCzk.change_pct) }} %
      </span>
      <span class="ml-1.5 text-xs text-neutral-500">{{ prevYearLabel }}</span>
    </div>
    <div v-else-if="summary.year < currentYear || totalCzk.prev_year === 0" class="text-xs text-neutral-400 mt-2.5">{{ t('dashboard.no_prev_year', { year: summary.prev_year }) }}</div>
    <div v-if="summary.year >= currentYear && totalCzk.prev_year !== 0" class="mt-2 text-xs text-neutral-500">
      {{ t('dashboard.full_year', { year: summary.prev_year }) }}
      <span class="font-mono font-medium text-neutral-700 whitespace-nowrap">{{ formatMoneyWhole(totalCzk.prev_year, 'CZK') }}</span>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-500">
      <span>{{ t('dashboard.revenue_total_czk_hint') }}</span>
      <span v-for="c in summary.kpi.per_currency" :key="`total-${c.currency}`" class="font-mono text-neutral-400">{{ formatMoneyWhole(c.this_year, c.currency) }}</span>
    </div>
  </div>

  <!-- Obrat po letech v CZK -->
  <div v-if="revenueByYear.length > 1" data-test="revenue-by-year"
    class="bg-surface border border-neutral-200 rounded-xl p-5 shadow-sm md:col-span-2"
    :class="singleCurrency ? 'order-last lg:col-span-3' : ''">
    <div class="flex items-baseline justify-between gap-3 mb-2">
      <div class="text-[11px] uppercase tracking-[0.14em] font-semibold text-neutral-500">{{ t('dashboard.revenue_by_year') }}</div>
      <div class="text-xs font-mono text-neutral-400 whitespace-nowrap">Σ CZK</div>
    </div>
    <MonthlyRevenueChart currency="CZK" horizontal-labels
      :labels="revenueByYear.map(r => String(r.year))"
      :values="revenueByYear.map(r => r.total)"
      :details="revenueByYear.map(r => `${r.invoiceCount} ${t('dashboard.invoices_unit')}`)" />
  </div>
</template>
