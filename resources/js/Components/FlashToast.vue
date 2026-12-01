<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const DEFAULT_DURATION = 4000;
const toasts = ref([]);
let seed = 0;
const timers = new Map();
const remaining = new Map();
const startedAt = new Map();
const paused = new Set();

const clearTimer = (id) => {
    const timer = timers.get(id);
    if (timer) {
        clearTimeout(timer);
        timers.delete(id);
    }
};

const dismiss = (id) => {
    clearTimer(id);
    remaining.delete(id);
    startedAt.delete(id);
    paused.delete(id);
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
};

const schedule = (id, duration) => {
    remaining.set(id, duration);
    startedAt.set(id, Date.now());
    clearTimer(id);
    timers.set(id, setTimeout(() => dismiss(id), duration));
};

const push = (type, message) => {
    if (!message) return;
    const id = ++seed;
    toasts.value.push({ id, type, message });
    schedule(id, DEFAULT_DURATION);
};

const pause = (id) => {
    if (!timers.has(id) || paused.has(id)) return;
    paused.add(id);
    clearTimer(id);
    const elapsed = Date.now() - (startedAt.get(id) ?? Date.now());
    remaining.set(id, Math.max(1000, (remaining.get(id) ?? DEFAULT_DURATION) - elapsed));
};

const resume = (id) => {
    if (!paused.has(id)) return;
    paused.delete(id);
    schedule(id, remaining.get(id) ?? DEFAULT_DURATION);
};

const typeClasses = (type) =>
    ({
        success: 'bg-gradient-to-r from-forest-600 to-forest-700 text-white',
        error: 'bg-gradient-to-r from-red-600 to-status-danger text-white',
        warning: 'bg-gradient-to-r from-amber-500 to-amber-600 text-white',
        info: 'bg-gradient-to-r from-sky-600 to-blue-700 text-white',
    })[type] ?? 'bg-gradient-to-r from-forest-600 to-forest-700 text-white';

watch(
    () => [
        page.props.flash?.success,
        page.props.flash?.error,
        page.props.flash?.info,
        page.props.flash?.warning,
    ],
    ([success, error, info, warning]) => {
        if (success) push('success', success);
        if (error) push('error', error);
        if (info) push('info', info);
        if (warning) push('warning', warning);
    },
    { immediate: true },
);

let lastErrorSignature = '';

watch(
    () => page.props.errors,
    (errors) => {
        const messages = Object.values(errors ?? {}).filter(Boolean);
        if (messages.length === 0) {
            lastErrorSignature = '';
            return;
        }

        const signature = messages.join('|');
        if (signature === lastErrorSignature) return;
        lastErrorSignature = signature;
        push('error', messages[0]);
    },
    { immediate: true, deep: true },
);

onBeforeUnmount(() => {
    timers.forEach((timer) => clearTimeout(timer));
    timers.clear();
});
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[80] flex flex-col items-center gap-3 px-4 sm:inset-x-auto sm:right-4 sm:items-end">
        <transition-group name="toast">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl p-4 shadow-lg ring-1 ring-white/20"
                :class="typeClasses(toast.type)"
                role="status"
                @mouseenter="pause(toast.id)"
                @mouseleave="resume(toast.id)"
            >
                <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/15">
                    <svg
                        v-if="toast.type === 'success'"
                        viewBox="0 0 24 24"
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <svg
                        v-else-if="toast.type === 'error'"
                        viewBox="0 0 24 24"
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="10" />
                        <line x1="15" y1="9" x2="9" y2="15" />
                        <line x1="9" y1="9" x2="15" y2="15" />
                    </svg>
                    <svg
                        v-else-if="toast.type === 'warning'"
                        viewBox="0 0 24 24"
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                        <line x1="12" y1="9" x2="12" y2="13" />
                        <line x1="12" y1="17" x2="12.01" y2="17" />
                    </svg>
                    <svg
                        v-else
                        viewBox="0 0 24 24"
                        class="h-5 w-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="16" x2="12" y2="12" />
                        <line x1="12" y1="8" x2="12.01" y2="8" />
                    </svg>
                </span>
                <p class="flex-1 text-sm font-medium leading-snug">{{ toast.message }}</p>
                <button
                    type="button"
                    class="shrink-0 rounded-full p-1 text-white/70 transition hover:bg-white/10 hover:text-white"
                    aria-label="Tutup notifikasi"
                    @click="dismiss(toast.id)"
                >
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="6" y1="6" x2="18" y2="18" />
                        <line x1="18" y1="6" x2="6" y2="18" />
                    </svg>
                </button>
            </div>
        </transition-group>
    </div>
</template>
