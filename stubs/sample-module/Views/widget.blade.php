{{-- Виджет построен исключительно на токенах nexum-tokens.css и Alpine.js (Zero-CDN) --}}
<section class="nx-ext-card" x-data="{ weight: 1000, get price() { return this.weight <= 2000 ? 350 : 590; } }">
  <span class="nx-mono nx-ext-card__label">ACME DELIVERY · ZERO-CDN</span>
  <h3 class="nx-ext-card__title">Расчёт доставки</h3>
  <label class="nx-ext-card__field">
    <span>Вес посылки: <strong class="nx-num" x-text="weight + ' г'"></strong></span>
    <input type="range" min="500" max="10000" step="500" x-model.number="weight">
  </label>
  <p class="nx-ext-card__price">Ориентировочно: <strong class="nx-num" x-text="price + ' ₽'"></strong></p>
</section>

<style>
.nx-ext-card{padding:var(--nx-sp-5,20px);background:var(--nx-surface-1,#fff);color:var(--nx-ink-primary,#0B0E14);border:1px solid var(--nx-border-default,rgba(11,14,20,.14));border-radius:var(--nx-radius-md,6px)}
.nx-ext-card__label{font-size:11px;font-weight:700;letter-spacing:.12em;color:var(--nx-accent-ink,#3630D6)}
.nx-ext-card__title{margin:6px 0 12px;font-size:var(--nx-text-h3,1.1rem)}
.nx-ext-card__field{display:grid;gap:6px;font-size:var(--nx-text-sm,.8125rem)}
.nx-ext-card__price{margin:12px 0 0;font-size:var(--nx-text-body,.9375rem)}
</style>
