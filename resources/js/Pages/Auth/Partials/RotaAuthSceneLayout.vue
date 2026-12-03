<script setup lang="ts">
import { onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        fastBus?: boolean;
        formTag?: boolean;
    }>(),
    {
        fastBus: false,
        formTag: true,
    }
);

const emit = defineEmits<{
    (e: 'submit'): void;
}>();

const isDark = ref(false);

const toggleTheme = () => {
    isDark.value = !isDark.value;
    try {
        localStorage.setItem('rota-tema', isDark.value ? 'dark' : 'light');
    } catch {
        // localStorage indisponível
    }
};

onMounted(() => {
    try {
        const saved = localStorage.getItem('rota-tema');
        if (saved) {
            isDark.value = saved === 'dark';
        } else {
            isDark.value = window.matchMedia('(prefers-color-scheme: dark)').matches;
        }
    } catch {
        isDark.value = false;
    }
});
</script>

<template>
    <!-- Definições SVG Compartilhadas para as Camadas de Cenário -->
    <svg width="0" height="0" class="absolute -z-50 pointer-events-none" aria-hidden="true">
        <defs>
            <!-- Montanhas -->
            <g id="mt">
                <path
                    d="M0 200V130L110 70L190 110L300 40L420 120L520 80L640 140L760 60L880 115L990 50L1100 105L1200 130V200Z"
                    style="fill: var(--mt)"
                />
                <path
                    d="M300 40L278 62L292 58L300 66L312 57L325 64ZM760 60L740 78L752 74L760 82L771 73L782 80ZM990 50L968 70L980 66L990 74L1002 65L1012 72Z"
                    style="fill: var(--snow)"
                />
            </g>
            <!-- Colinas -->
            <g id="hl">
                <path
                    d="M0 140V70C100 30 220 30 330 65C440 100 520 40 640 40C780 40 840 95 960 85C1060 77 1130 40 1200 70V140Z"
                    style="fill: var(--hill)"
                />
            </g>
            <!-- Árvore Redonda -->
            <g id="tr">
                <rect x="-3" y="-28" width="6" height="28" style="fill: var(--trunk)" />
                <circle cx="0" cy="-42" r="19" style="fill: var(--tree1)" />
                <circle cx="-9" cy="-34" r="12" style="fill: var(--tree2)" />
            </g>
            <!-- Pinheiro -->
            <g id="pn">
                <rect x="-2" y="-12" width="4" height="12" style="fill: var(--trunk)" />
                <path d="M0 -62L-17 -30H-9L-22 -8H22L9 -30H17Z" style="fill: var(--tree2)" />
            </g>
            <!-- Escola Municipal -->
            <g id="sc">
                <rect x="0" y="-46" width="96" height="46" style="fill: var(--brick)" />
                <path d="M-6 -46L48 -72L102 -46Z" style="fill: var(--roof)" />
                <rect x="40" y="-24" width="16" height="24" rx="2" style="fill: var(--roof)" />
                <rect x="10" y="-36" width="16" height="14" rx="2" fill="#BFE6F8" />
                <rect x="70" y="-36" width="16" height="14" rx="2" fill="#BFE6F8" />
                <path d="M48 -72V-94" stroke="#6B7886" stroke-width="2" />
                <rect x="49" y="-94" width="14" height="8" fill="#E5484D" />
            </g>
            <!-- Faixa com Vegetação e Escola -->
            <g id="tt">
                <use href="#tr" transform="translate(40 100)" />
                <use href="#pn" transform="translate(95 100)" />
                <use href="#tr" transform="translate(150 100) scale(.8)" />
                <use href="#pn" transform="translate(260 100) scale(1.2)" />
                <use href="#tr" transform="translate(335 100)" />
                <use href="#pn" transform="translate(400 100)" />
                <use href="#pn" transform="translate(470 100) scale(.9)" />
                <use href="#tr" transform="translate(560 100) scale(1.2)" />
                <use href="#pn" transform="translate(640 100)" />
                <use href="#tr" transform="translate(700 100) scale(.8)" />
                <use href="#sc" transform="translate(790 100)" />
                <use href="#pn" transform="translate(960 100) scale(1.1)" />
                <use href="#tr" transform="translate(1030 100)" />
                <use href="#pn" transform="translate(1090 100) scale(.9)" />
                <use href="#tr" transform="translate(1150 100) scale(1.1)" />
            </g>
        </defs>
    </svg>

    <div class="rota-login" :class="{ 'dark-theme': isDark }">
        <!-- Cenário Animado Ilustrado -->
        <div class="scene" :class="{ go: fastBus }" aria-hidden="true">
            <div class="stars" />
            <div class="sun" />

            <!-- Nuvens Deslizantes -->
            <div class="cloud c1">
                <svg viewBox="0 0 120 50">
                    <path d="M20 40a14 14 0 0 1 2-28 20 20 0 0 1 38-4 16 16 0 0 1 28 8 12 12 0 0 1 4 24z" fill="var(--cloud)" />
                </svg>
            </div>
            <div class="cloud c2">
                <svg viewBox="0 0 120 50">
                    <path d="M20 40a14 14 0 0 1 2-28 20 20 0 0 1 38-4 16 16 0 0 1 28 8 12 12 0 0 1 4 24z" fill="var(--cloud)" />
                </svg>
            </div>
            <div class="cloud c3">
                <svg viewBox="0 0 120 50">
                    <path d="M20 40a14 14 0 0 1 2-28 20 20 0 0 1 38-4 16 16 0 0 1 28 8 12 12 0 0 1 4 24z" fill="var(--cloud)" />
                </svg>
            </div>
            <div class="cloud c4">
                <svg viewBox="0 0 120 50">
                    <path d="M20 40a14 14 0 0 1 2-28 20 20 0 0 1 38-4 16 16 0 0 1 28 8 12 12 0 0 1 4 24z" fill="var(--cloud)" />
                </svg>
            </div>

            <!-- Camadas com Parallax Infinito -->
            <div class="layer l-mt">
                <div class="track">
                    <svg v-for="i in 4" :key="'mt-' + i" class="tile" viewBox="0 0 1200 200" width="1200" height="200">
                        <use href="#mt" />
                    </svg>
                </div>
            </div>
            <div class="layer l-hl">
                <div class="track">
                    <svg v-for="i in 4" :key="'hl-' + i" class="tile" viewBox="0 0 1200 140" width="1200" height="140">
                        <use href="#hl" />
                    </svg>
                </div>
            </div>
            <div class="layer l-tr">
                <div class="track">
                    <svg v-for="i in 4" :key="'tr-' + i" class="tile" viewBox="0 0 1200 100" width="1200" height="100">
                        <use href="#tt" />
                    </svg>
                </div>
            </div>

            <div class="ground" />

            <!-- Pista Asfaltada com Ônibus Escolar Animado -->
            <div class="road">
                <div class="bus">
                    <div class="bob">
                        <span class="puff" />
                        <span class="puff" />
                        <span class="puff" />
                        <svg viewBox="0 0 260 120">
                            <defs>
                                <linearGradient id="beam" x1="0" x2="1">
                                    <stop offset="0" stop-color="#FFF3B0" stop-opacity=".9" />
                                    <stop offset="1" stop-color="#FFF3B0" stop-opacity="0" />
                                </linearGradient>
                            </defs>
                            <ellipse cx="128" cy="116" rx="112" ry="4" fill="#000" opacity=".25" />
                            <path d="M246 70L350 36V104Z" fill="url(#beam)" style="opacity: var(--beam)" />
                            <rect x="60" y="14" width="14" height="5" rx="2" fill="#E5484D" />
                            <rect x="180" y="14" width="14" height="5" rx="2" fill="#FFB020" />
                            <rect x="10" y="18" width="232" height="76" rx="14" fill="#F7B500" />
                            <rect x="10" y="64" width="232" height="4" fill="#1B2A3B" />
                            <rect x="10" y="76" width="232" height="3" fill="#1B2A3B" />
                            <g fill="#BFE6F8">
                                <rect x="24" y="28" width="28" height="24" rx="4" />
                                <rect x="58" y="28" width="28" height="24" rx="4" />
                                <rect x="92" y="28" width="28" height="24" rx="4" />
                                <rect x="126" y="28" width="28" height="24" rx="4" />
                                <rect x="160" y="28" width="28" height="24" rx="4" />
                            </g>
                            <rect x="194" y="28" width="24" height="46" rx="3" fill="#9FD3EE" />
                            <path d="M206 28V74" stroke="#1B2A3B" stroke-width="2" />
                            <path d="M224 28H236a6 6 0 0 1 6 6V52H224Z" fill="#BFE6F8" />
                            <text
                                x="118"
                                y="88"
                                text-anchor="middle"
                                font-family="'Nunito Sans', Arial, sans-serif"
                                font-weight="800"
                                font-size="8"
                                letter-spacing="2"
                                fill="#1B2A3B"
                            >
                                ESCOLAR
                            </text>
                            <rect x="238" y="80" width="12" height="12" rx="3" fill="#1B2A3B" />
                            <circle cx="244" cy="70" r="5" fill="#FFF3B0" />
                            <rect x="8" y="70" width="5" height="9" rx="1" fill="#E5484D" />
                            <circle cx="62" cy="96" r="21" fill="#1B2A3B" />
                            <circle cx="62" cy="98" r="16" fill="#11181F" />
                            <g class="wheel">
                                <circle cx="62" cy="98" r="8" fill="#CBD3DC" />
                                <path d="M54 98H70M62 90V106" stroke="#6B7886" stroke-width="2" />
                            </g>
                            <circle cx="190" cy="96" r="21" fill="#1B2A3B" />
                            <circle cx="190" cy="98" r="16" fill="#11181F" />
                            <g class="wheel">
                                <circle cx="190" cy="98" r="8" fill="#CBD3DC" />
                                <path d="M182 98H198M190 90V106" stroke="#6B7886" stroke-width="2" />
                            </g>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botão de Alternar Dia/Noite -->
        <button
            class="theme"
            type="button"
            :title="isDark ? 'Mudar para tema diurno' : 'Mudar para tema noturno'"
            :aria-label="isDark ? 'Mudar para tema diurno' : 'Mudar para tema noturno'"
            @click="toggleTheme"
        >
            ◐
        </button>

        <!-- Container do Card Centralizado -->
        <main class="wrap">
            <form v-if="formTag" class="card" @submit.prevent="emit('submit')">
                <div class="brand">
                    <img
                        src="/logo-gtem.png"
                        alt="Logo GTEM"
                        class="h-10 w-10 object-contain drop-shadow-sm select-none"
                    />
                    <div>
                        GTEM RotaEscolar
                        <small>Prefeitura de Pirapora / MG • SEMED</small>
                    </div>
                </div>

                <slot />
            </form>

            <div v-else class="card">
                <div class="brand">
                    <img
                        src="/logo-gtem.png"
                        alt="Logo GTEM"
                        class="h-10 w-10 object-contain drop-shadow-sm select-none"
                    />
                    <div>
                        GTEM RotaEscolar
                        <small>Prefeitura de Pirapora / MG • SEMED</small>
                    </div>
                </div>

                <slot />
            </div>
        </main>
    </div>
</template>

<style scoped>
.rota-login {
    --sky1: #5DB8EE;
    --sky2: #D6F1FF;
    --sun: #FFD84D;
    --sunglow: rgba(255, 216, 77, 0.55);
    --cloud: #fff;
    --stars: 0;
    --mt: #86A5C0;
    --snow: #F3F9FD;
    --hill: #63B166;
    --tree1: #34944F;
    --tree2: #206F3D;
    --trunk: #6B4A2F;
    --brick: #E2724F;
    --roof: #A64B33;
    --grass: #4E9C50;
    --asphalt: #3A4350;
    --asphalt2: #2C333D;
    --edge: #F2F4F6;
    --line: #FFD84D;
    --beam: 0.12;
    --puff: rgba(255, 255, 255, 0.7);
    --card: rgba(255, 255, 255, 0.94);
    --ink: #1B2A3B;
    --muted: #586A7C;
    --field: #fff;
    --bd: #C5D0DB;
    --focus: #1F5FBF;
    --seg: #E9EFF5;
    --err: #B3261E;

    position: relative;
    min-height: 100vh;
    height: 100vh;
    overflow: hidden;
    color: var(--ink);
    font-family: 'Nunito Sans', system-ui, -apple-system, sans-serif;
    transition: background 0.5s ease;
}

.rota-login.dark-theme {
    --sky1: #0C1836;
    --sky2: #4D4C94;
    --sun: #E9EEF8;
    --sunglow: rgba(190, 205, 240, 0.35);
    --cloud: rgba(255, 255, 255, 0.16);
    --stars: 0.9;
    --mt: #2E3B63;
    --snow: #8EA1CA;
    --hill: #21504C;
    --tree1: #15523B;
    --tree2: #0E3A2B;
    --trunk: #3B2A1C;
    --brick: #8E4036;
    --roof: #5A2A26;
    --grass: #1C4B3A;
    --asphalt: #222831;
    --asphalt2: #171B22;
    --edge: #B9BEC8;
    --beam: 0.85;
    --puff: rgba(255, 255, 255, 0.3);
    --card: rgba(16, 26, 48, 0.92);
    --ink: #EEF3FA;
    --muted: #A9B8CD;
    --field: rgba(255, 255, 255, 0.08);
    --bd: #3E4F72;
    --focus: #8DB6FF;
    --seg: rgba(255, 255, 255, 0.08);
    --err: #FFB4AB;
}

.scene {
    position: fixed;
    inset: 0;
    overflow: hidden;
    background: linear-gradient(var(--sky1), var(--sky2) 72%);
    transition: background 0.5s ease;
}

.stars {
    position: absolute;
    inset: 0;
    opacity: var(--stars);
    transition: opacity 0.5s ease;
    background:
        radial-gradient(1.5px 1.5px at 8% 14%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 22% 30%, #fff, transparent),
        radial-gradient(2px 2px at 35% 10%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 48% 24%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 61% 12%, #fff, transparent),
        radial-gradient(2px 2px at 74% 32%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 90% 20%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 15% 46%, #fff, transparent),
        radial-gradient(1.5px 1.5px at 83% 48%, #fff, transparent);
}

.sun {
    position: absolute;
    top: 6%;
    right: 12%;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    background: var(--sun);
    box-shadow: 0 0 70px 24px var(--sunglow);
    animation: glow 6s ease-in-out infinite alternate;
}

.cloud {
    position: absolute;
    left: -220px;
    animation: cloud linear infinite;
}

.cloud svg {
    display: block;
    width: 100%;
    height: auto;
}

.c1 { top: 7%; width: 150px; animation-duration: 80s; animation-delay: -25s; }
.c2 { top: 18%; width: 104px; animation-duration: 110s; animation-delay: -70s; }
.c3 { top: 4%; width: 190px; animation-duration: 140s; animation-delay: -10s; }
.c4 { top: 26%; width: 120px; animation-duration: 95s; animation-delay: -50s; }

.layer {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 112px;
    overflow: hidden;
}

.track {
    display: flex;
    width: max-content;
    animation: slide var(--t) linear infinite;
}

.tile {
    flex: none;
    display: block;
}

.l-mt { height: 180px; --t: 150s; }
.l-hl { height: 130px; --t: 80s; }
.l-tr { height: 95px; --t: 26s; }

.ground {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 96px;
    height: 28px;
    background: var(--grass);
}

.road {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 98px;
    background: linear-gradient(var(--asphalt), var(--asphalt2));
}

.road::before {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    top: 0;
    height: 4px;
    background: var(--edge);
}

.road::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    top: 50%;
    height: 5px;
    margin-top: -6px;
    background: repeating-linear-gradient(90deg, var(--line) 0 46px, transparent 46px 92px);
    animation: dash 0.9s linear infinite;
}

.bus {
    position: absolute;
    z-index: 2;
    left: 0;
    bottom: 10px;
    margin-left: -300px;
    width: clamp(170px, 22vw, 250px);
    animation: drive 22s linear infinite;
}

.go .bus {
    animation-duration: 6s;
}

.bob {
    position: relative;
    animation: bob 0.4s ease-in-out infinite alternate;
}

.bus svg {
    display: block;
    width: 100%;
    height: auto;
    overflow: visible;
}

.wheel {
    transform-box: fill-box;
    transform-origin: center;
    animation: spin 1s linear infinite;
}

.go .wheel {
    animation-duration: 0.35s;
}

.puff {
    position: absolute;
    left: 0;
    bottom: 22%;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--puff);
    opacity: 0;
    animation: puff 1.6s ease-out infinite;
}

.puff:nth-child(2) { animation-delay: 0.55s; }
.puff:nth-child(3) { animation-delay: 1.1s; }

@keyframes slide { to { transform: translateX(-1200px); } }
@keyframes cloud { to { transform: translateX(calc(100vw + 440px)); } }
@keyframes drive { to { transform: translateX(calc(100vw + 620px)); } }
@keyframes dash { to { background-position-x: -92px; } }
@keyframes bob { to { transform: translateY(-2px); } }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes glow { to { box-shadow: 0 0 90px 34px var(--sunglow); } }
@keyframes puff {
    0% { opacity: 0.6; transform: translate(0, 0) scale(0.6); }
    100% { opacity: 0; transform: translate(-46px, -18px) scale(2.2); }
}

.theme {
    position: fixed;
    z-index: 20;
    top: 14px;
    right: 14px;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.4);
    background: var(--card);
    color: var(--ink);
    font-size: 1.25rem;
    cursor: pointer;
    backdrop-filter: blur(8px);
    transition: transform 0.2s, background 0.3s;
    display: grid;
    place-items: center;
}

.theme:hover {
    transform: scale(1.08);
}

.wrap {
    position: relative;
    z-index: 10;
    height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 12px 16px 110px;
    box-sizing: border-box;
}

.card {
    width: min(425px, 100%);
    padding: 22px 24px 18px;
    border-radius: 20px;
    background: var(--card);
    backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 20px 50px rgba(10, 25, 45, 0.25);
    animation: rise 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: 'Fredoka', 'Trebuchet MS', sans-serif;
    font-weight: 600;
    font-size: 1.15rem;
    line-height: 1;
}

.brand small {
    display: block;
    margin-top: 3px;
    font-family: 'Nunito Sans', sans-serif;
    font-weight: 600;
    font-size: 0.78rem;
    color: var(--muted);
}

/* Estilos padronizados para os slots de Login e 2FA */
.card :deep(h1) {
    margin: 14px 0 2px;
    font-family: 'Fredoka', 'Trebuchet MS', sans-serif;
    font-weight: 600;
    font-size: 1.6rem;
    line-height: 1.15;
}

.card :deep(.sub) {
    margin: 0 0 12px;
    font-size: 0.88rem;
    color: var(--muted);
}

.card :deep(.field) {
    margin-bottom: 12px;
}

.card :deep(.field > label) {
    display: block;
    margin-bottom: 5px;
    font-weight: 700;
    font-size: 0.86rem;
}

.card :deep(.ctl) {
    position: relative;
}

.card :deep(input[type="text"]),
.card :deep(input[type="email"]),
.card :deep(input[type="password"]) {
    width: 100%;
    height: 44px;
    padding: 0 14px;
    border-radius: 11px;
    border: 1.5px solid var(--bd);
    background: var(--field);
    color: var(--ink);
    font: inherit;
    font-size: 0.88rem;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.card :deep(input[type="password"].has-btn) {
    padding-right: 76px;
}

.card :deep(input::placeholder) {
    color: var(--muted);
    opacity: 0.75;
}

.card :deep(input[type="text"]:focus),
.card :deep(input[type="email"]:focus),
.card :deep(input[type="password"]:focus) {
    outline: none;
    border-color: var(--focus);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--focus) 28%, transparent);
}

.card :deep(.has-error) {
    border-color: var(--err) !important;
}

.card :deep(.eye) {
    position: absolute;
    right: 5px;
    top: 4px;
    height: 34px;
    padding: 0 10px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--muted);
    font: 700 0.82rem 'Nunito Sans', sans-serif;
    cursor: pointer;
    transition: color 0.2s;
}

.card :deep(.eye:hover) {
    color: var(--ink);
}

.card :deep(.row) {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 2px 0 10px;
    font-size: 0.86rem;
}

.card :deep(.row label) {
    display: flex;
    align-items: center;
    gap: 7px;
    cursor: pointer;
}

.card :deep(.row input[type="checkbox"]) {
    width: 16px;
    height: 16px;
    accent-color: #F7B500;
}

.card :deep(.row a) {
    color: var(--ink);
    font-weight: 700;
    font-size: 0.84rem;
    text-underline-offset: 3px;
    text-decoration: none;
}

.card :deep(.row a:hover) {
    text-decoration: underline;
}

.card :deep(.msg) {
    min-height: 1.3em;
    margin: 0 0 8px;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--err);
}

.card :deep(.msg.ok) {
    color: #059669;
}

.card :deep(.btn) {
    width: 100%;
    height: 44px;
    border: 0;
    border-radius: 11px;
    background: #F7B500;
    color: #1B2A3B;
    font: 600 1.05rem 'Fredoka', 'Trebuchet MS', sans-serif;
    cursor: pointer;
    box-shadow: 0 4px 0 #B88700;
    transition: transform 0.12s, box-shadow 0.12s, filter 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.card :deep(.btn:hover:not([disabled])) {
    filter: brightness(1.05);
}

.card :deep(.btn:active:not([disabled])) {
    transform: translateY(3px);
    box-shadow: 0 1px 0 #B88700;
}

.card :deep(.btn[disabled]) {
    opacity: 0.55;
    cursor: not-allowed;
}

.card :deep(.help-box) {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid var(--bd);
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.card :deep(.help-text) {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: 0.78rem;
    color: var(--muted);
    text-align: center;
}

.card :deep(.help-icon) {
    width: 13px;
    height: 13px;
    flex-shrink: 0;
    color: #D97706;
}

.card :deep(.family-link) {
    text-align: center;
}

.card :deep(.family-link a) {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--focus);
    text-decoration: none;
}

.card :deep(.family-link a:hover) {
    text-decoration: underline;
}

.card :deep(.arrow-icon) {
    width: 12px;
    height: 12px;
}

@media (max-width: 480px) {
    .card {
        padding: 18px 16px 14px;
    }
    .sun {
        right: 8%;
        width: 64px;
        height: 64px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .scene * {
        animation: none !important;
    }
    .card {
        animation: none;
    }
    .bus {
        margin-left: 0;
        left: 14%;
    }
}
</style>
