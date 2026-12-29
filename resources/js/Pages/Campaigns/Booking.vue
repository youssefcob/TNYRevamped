<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageMeta from '@/Components/Admin/PageMeta.vue';
import BookingForm from '@/Components/CampaignBooking/BookingForm.vue';
import { findRole, toRole, type Position } from '@/Components/CampaignBooking/roles';

const props = defineProps<{
    positions?: Position[];
}>();

const roles = computed(() => (props.positions ?? []).map(toRole));

// Read from the Inertia URL rather than window.location so it also works during SSR.
const query = computed(() => new URL(usePage().url, 'http://localhost').searchParams);

/** An ad links to ?role=pt (or a position slug) to set the headline and preselect the role. */
const adRole = computed(() => findRole(roles.value, query.value.get('role')));

const TRACKING_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];
const tracking = computed(() => Object.fromEntries(
    TRACKING_KEYS.flatMap(k => (query.value.get(k) ? [[k, query.value.get(k) as string]] : [])),
));

/** "PT, PTA, OT & SLP" while the list is short enough for a headline. */
function joinList(items: string[]): string {
    return items.length > 1 ? `${items.slice(0, -1).join(', ')} & ${items[items.length - 1]}` : items[0] ?? '';
}
const headlineRoles = computed(() => {
    if (adRole.value) return adRole.value.name;
    const abbrs = roles.value.map(r => r.abbr);
    return abbrs.length && abbrs.length <= 6 ? joinList(abbrs) : 'Therapy & Healthcare';
});
const rolesSentence = computed(() => joinList(roles.value.map(r => (r.abbr ? `${r.name} (${r.abbr})` : r.name))));

const formRef = ref<InstanceType<typeof BookingForm> | null>(null);

function pickRole(title: string) {
    formRef.value?.pick(title);
    document.getElementById('apply')?.scrollIntoView({ behavior: 'smooth' });
}

const PHONE = '(347) 441-4283';
const PHONE_HREF = 'tel:+13474414283';
</script>

<template>
    <PageMeta page="campaign-booking" path="/campaign/booking"
        default-title="Therapy Jobs in NYC · Apply in 2 Minutes | TNY Staffing"
        default-description="Licensed therapy jobs across New York City. Full-time, part-time and per diem in outpatient, SNF, schools, hospitals and home care. Apply in 2 minutes." />
    <Head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="" />
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
    </Head>

    <div class="cb">
        <header class="top">
            <div class="wrap">
                <!-- Not a link: this ad landing page has no navigation away from it. -->
                <div class="brand">
                    <img src="/images/tnylogo.png" alt="TNY Staffing Corporation" class="logo" />
                    <span class="tag">Licensed Therapy Jobs · NYC</span>
                </div>
                <a class="top-call" :href="PHONE_HREF">
                    <span class="ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg></span>
                    <span class="call-txt"><small>Talk to a recruiter</small>{{ PHONE }}</span>
                </a>
            </div>
        </header>

        <!-- HERO + FORM -->
        <div class="hero" id="apply">
            <div class="wrap">
                <div>
                    <span class="pill"><span class="dot"></span>Now hiring licensed clinicians across NYC</span>
                    <h1><em>{{ headlineRoles }}</em> Jobs in NYC.</h1>
                    <p class="lead">Full-time, part-time and per diem roles in outpatient clinics, SNFs, schools, hospitals and home care. Apply once and a TNY recruiter matches you with openings that fit your license, setting and schedule.</p>
                    <ul class="checks">
                        <li v-for="(c, i) in [
                            ['For licensed clinicians', ', or license in process'],
                            ['New grads welcome', ', including SLP CFs'],
                            ['Full-time, part-time or per diem', ', your schedule'],
                            ['Apply in 2 minutes', ', with your resume'],
                        ]" :key="i">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="11" fill="#0FA3A3"/><path d="M7 12.5l3.2 3L17 9" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span><strong>{{ c[0] }}</strong>{{ c[1] }}</span>
                        </li>
                    </ul>
                    <div class="hero-ctas">
                        <a class="btn btn-ghost" :href="PHONE_HREF">Call {{ PHONE }}</a>
                    </div>
                    <div v-if="roles.length" class="roles-mini">
                        <span v-for="role in roles" :key="role.id">{{ role.title }}</span>
                    </div>
                </div>

                <BookingForm ref="formRef" :roles="roles" :selected="adRole?.title" :tracking="tracking" />
            </div>
        </div>

        <!-- TRUST STRIP -->
        <div class="strip">
            <div class="wrap">
                <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>Therapy staffing specialists</div>
                <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>NYC-based team · 575 8th Ave</div>
                <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Full-time, part-time &amp; per diem</div>
            </div>
        </div>

        <!-- ROLES (from the available positions) -->
        <section v-if="roles.length">
            <div class="wrap center">
                <div class="eyebrow">Open roles</div>
                <h2 class="sec-h">{{ roles.length === 1 ? 'One role.' : `${roles.length} roles.` }} One application.</h2>
                <p class="sec-p">We place licensed therapy professionals with healthcare facilities across New York City. Tap your role to start.</p>
                <div class="roles">
                    <button v-for="role in roles" :key="role.id" type="button" class="role" @click="pickRole(role.title)">
                        <span v-if="role.abbr" class="ab">{{ role.abbr }}</span>
                        <h3>{{ role.name }}</h3>
                        <p v-if="role.description">{{ role.description }}</p>
                        <span class="go">Apply →</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- SETTINGS -->
        <section class="settings">
            <div class="wrap center">
                <div class="eyebrow">Where you'll work</div>
                <h2 class="sec-h">Choose the setting that fits you</h2>
                <div class="set-grid">
                    <div class="set"><div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></div><h3>Outpatient Clinics</h3></div>
                    <div class="set"><div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M12 8v6M9 11h6"/></svg></div><h3>Skilled Nursing (SNF)</h3></div>
                    <div class="set"><div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></div><h3>Schools &amp; EI</h3></div>
                    <div class="set"><div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 21V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16"/><path d="M2 21h20M12 7v6M9 10h6"/></svg></div><h3>Hospitals</h3></div>
                    <div class="set"><div class="ic"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l9-7 9 7v10H3z"/><path d="M10 21v-5h4v5"/></svg></div><h3>Home Care</h3></div>
                </div>
            </div>
        </section>

        <!-- HOW IT WORKS -->
        <section>
            <div class="wrap center">
                <div class="eyebrow">How it works</div>
                <h2 class="sec-h">From application to first day</h2>
                <div class="how-grid">
                    <div class="how"><div class="n">1</div><h3>Apply in 2 minutes</h3><p>Pick your role and license status, add your contact details and resume.</p></div>
                    <div class="how"><div class="n">2</div><h3>Talk to a recruiter</h3><p>A TNY recruiter reviews your profile and walks you through matching openings.</p></div>
                    <div class="how"><div class="n">3</div><h3>Start working</h3><p>We coordinate interviews, credentialing and onboarding with the facility.</p></div>
                </div>
            </div>
        </section>

        <!-- WHY -->
        <section class="why">
            <div class="wrap">
                <div class="eyebrow">Why TNY Staffing</div>
                <h2 class="sec-h">Built for licensed therapy professionals</h2>
                <div class="why-grid">
                    <div class="w"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/></svg><h3>Therapy specialists</h3><p>We specialize in rehab staffing, including pediatric, neuro, vestibular, pelvic floor and lymphedema roles.</p></div>
                    <div class="w"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><h3>Your schedule</h3><p>Full-time, part-time or per diem. Tell us what works and we match you with it.</p></div>
                    <div class="w"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v13.5"/><path d="M8 8h8M8 12h8M8 16h5"/></svg><h3>We handle the paperwork</h3><p>Credentialing and onboarding are coordinated with the facility so you can focus on patients.</p></div>
                </div>
            </div>
        </section>

        <!-- VISA -->
        <section class="visa">
            <div class="wrap">
                <div class="visa-card">
                    <div class="eyebrow">Visa support</div>
                    <h2 class="sec-h">Do we offer H-1B sponsorship or transfer in New York? We've got you!</h2>
                    <p>Yes, TNY Staffing offers H-1B sponsorship opportunities for eligible F-1 visa holders, as well as H-1B transfers for qualified professionals.</p>
                    <p>Looking for opportunities anywhere in New York? Let's talk! Apply today and let us walk you through your options.</p>
                    <a class="btn btn-primary" href="#apply">Send us your resume and let's get started</a>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section>
            <div class="wrap">
                <div class="center">
                    <div class="eyebrow">FAQ</div>
                    <h2 class="sec-h">Questions before you apply</h2>
                </div>
                <div class="faq">
                    <details v-if="roles.length" open><summary>Which roles are you hiring for?</summary><p>We're hiring {{ rolesSentence }}.</p></details>
                    <details><summary>Do I need a New York license?</summary><p>A New York license is preferred. If your license is in process, or you're licensed in another state and applying for New York, you can still apply and a recruiter will walk you through next steps.</p></details>
                    <details><summary>I'm a new grad. Can I apply?</summary><p>Yes. New grads are welcome, including SLP Clinical Fellows (CF).</p></details>
                    <details><summary>Do I need a resume?</summary><p>Yes. Upload your resume as a PDF or Word file (up to 2 MB) in step 2 of the application.</p></details>
                    <details><summary>How do I reach a recruiter?</summary><p>Call {{ PHONE }}, Monday to Friday, 9:00 AM – 5:00 PM, or email staffing@tnystaffing.com.</p></details>
                </div>
            </div>
        </section>

        <div class="final">
            <div class="wrap">
                <h2>Your next NYC therapy role starts here</h2>
                <p>Apply in 2 minutes and a recruiter calls you back.</p>
                <a class="btn btn-primary" href="#apply">Start My Application →</a>
            </div>
        </div>

        <footer>
            <div class="wrap">
                <div><img src="/images/tnylogofooter.png" alt="TNY Staffing Corporation" class="flogo" />575 8th Ave, 10th Floor<br>New York, NY 10018</div>
                <div><strong>Contact</strong><a :href="PHONE_HREF">{{ PHONE }}</a><br><a href="mailto:staffing@tnystaffing.com">staffing@tnystaffing.com</a></div>
                <div><strong>Hours</strong>Mon–Fri 9:00 AM – 5:00 PM<br>Sat–Sun Closed</div>
                <div><strong>&nbsp;</strong>© {{ new Date().getFullYear() }} TNY Staffing Corporation</div>
            </div>
        </footer>

        <div class="sticky">
            <a class="btn call" :href="PHONE_HREF">📞 Call</a>
            <a class="btn btn-primary" href="#apply">Apply in 2 Min</a>
        </div>
    </div>
</template>

<style>
/* Zero-specificity reset (:where) so every rule below, element selectors included, overrides it. */
:where(.cb, .cb *) { box-sizing: border-box; margin: 0; padding: 0; }
</style>

<style scoped>
.cb {
    /* The site's palette (resources/css/_variables.scss) */
    --navy: #142235; --sand: #D6B98C; --cream: #FBF8F3; --orange: #FF9B37; --blue: #24A8E0;
    --teal: #2F8F83; --teal-d: #24756B; --teal-l: #EAF4F2; --mint: #2DBFAD;
    --ink: #222222; --muted: #5F6368; --line: #E7E2DA; --bg: var(--cream);
    --err: #D93D3D; --r: 24px; --shadow: 0 14px 34px rgba(20,34,53,.10);
    --hero: linear-gradient(-36.6deg, rgb(214,185,140) .24%, rgba(0,33,71,.9) 61%, rgb(0,33,71) 99.76%);
    font-family: Poppins, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    color: var(--ink); background: #fff; line-height: 1.55; -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}
.cb h1, .cb h2, .cb h3, .brand { font-family: Montserrat, Poppins, sans-serif; letter-spacing: -.02em; }
.cb a { color: inherit; }
.wrap { max-width: 1160px; margin: 0 auto; padding: 0 20px; }
#apply { scroll-margin-top: 64px; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; border-radius: 40px; padding: 15px 28px; font: 700 16px Montserrat, Poppins, sans-serif; cursor: pointer; text-decoration: none; transition: transform .15s, background .15s; }
.btn-primary { background: var(--orange); color: var(--navy); box-shadow: 0 8px 20px rgba(255,155,55,.30); }
.btn-primary:hover { background: #F58A1F; transform: translateY(-1px); }
.btn-ghost { background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.25); }
.btn-ghost:hover { border-color: #fff; }

/* top bar */
.top { background: rgba(15,43,61,.97); backdrop-filter: blur(8px); color: #fff; position: sticky; top: 0; z-index: 50; border-bottom: 1px solid rgba(255,255,255,.08); }
.top .wrap { display: flex; align-items: center; justify-content: space-between; height: 64px; }
.brand { display: flex; align-items: center; gap: 14px; user-select: none; }
.brand .logo { height: 34px; width: auto; display: block; }
.brand .tag { font-size: 12px; opacity: .7; padding-left: 14px; border-left: 1px solid rgba(255,255,255,.25); }
.top-call { display: flex; align-items: center; gap: 10px; text-decoration: none; font-weight: 600; }
.top-call .ico { width: 36px; height: 36px; border-radius: 50%; background: var(--orange); color: var(--navy); display: grid; place-items: center; }
.top-call .call-txt small { display: block; font-size: 11px; opacity: .7; font-weight: 500; }

/* hero */
.hero { background: var(--hero); color: #fff; padding: 56px 0 72px; overflow: hidden; }
.hero .wrap { display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: start; }
.pill { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); padding: 7px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; }
.pill .dot { width: 8px; height: 8px; border-radius: 50%; background: #3EE08A; box-shadow: 0 0 0 4px rgba(62,224,138,.25); }
.hero h1 { font-size: clamp(32px, 4.6vw, 50px); line-height: 1.12; margin: 18px 0 16px; font-weight: 700; }
.hero h1 em { font-style: normal; color: var(--orange); }
.hero .lead { font-size: 18px; opacity: .88; max-width: 560px; }
.checks { list-style: none; margin: 26px 0 30px; display: grid; gap: 12px; }
.checks li { display: flex; gap: 12px; align-items: flex-start; font-size: 16px; }
.checks svg { flex: none; margin-top: 2px; }
.hero-ctas { display: flex; gap: 12px; flex-wrap: wrap; }
.roles-mini { margin-top: 30px; display: flex; flex-wrap: wrap; gap: 8px; }
.roles-mini span { font-size: 12.5px; background: rgba(255,255,255,.1); padding: 6px 12px; border-radius: 999px; border: 1px solid rgba(255,255,255,.12); }

/* sections */
section { padding: 72px 0; }
.eyebrow { font-size: 14px; font-weight: 500; color: var(--orange); text-transform: uppercase; letter-spacing: .06em; }
.sec-h { font-size: clamp(26px, 3.2vw, 36px); margin: 8px 0 12px; line-height: 1.2; font-weight: 700; color: var(--navy); }
.sec-p { color: var(--muted); max-width: 640px; font-size: 17px; }
.center { text-align: center; }
.center .sec-p { margin: 0 auto; }

.strip { background: #fff; border-bottom: 1px solid var(--line); padding: 22px 0; }
.strip .wrap { display: flex; justify-content: space-around; gap: 20px; flex-wrap: wrap; }
.strip .wrap > div { display: flex; align-items: center; gap: 10px; font-weight: 600; color: var(--navy); font-size: 15px; }
.strip svg { color: var(--teal); }

.roles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-top: 36px; }
.role { border: 1.5px solid transparent; border-radius: var(--r); padding: 24px 22px; background: var(--cream); cursor: pointer; transition: all .18s; text-align: left; font: inherit; color: inherit; }
.role:hover { border-color: var(--sand); background: #fff; box-shadow: var(--shadow); transform: translateY(-2px); }
.role .ab { display: inline-grid; place-items: center; min-width: 44px; height: 44px; padding: 0 8px; border-radius: 12px; background: var(--teal-l); color: var(--teal-d); font: 800 14px Montserrat, Poppins, sans-serif; margin-bottom: 12px; }
.role h3 { font-size: 16px; color: var(--navy); margin-bottom: 4px; }
.role p { font-size: 13px; color: var(--muted); display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; }
.role .go { display: inline-flex; margin-top: 12px; font-size: 13px; font-weight: 600; color: var(--orange); }

.settings { background: var(--bg); }
.set-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-top: 36px; }
.set { background: #fff; border-radius: var(--r); padding: 26px 16px; text-align: center; box-shadow: 0 6px 18px rgba(20,34,53,.05); }
.set .ic { width: 52px; height: 52px; border-radius: 14px; background: var(--navy); color: #fff; display: grid; place-items: center; margin: 0 auto 12px; }
.set h3 { font-size: 15px; color: var(--navy); }

.how-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; margin-top: 40px; text-align: left; }
.how { padding: 30px; border-radius: var(--r); background: var(--cream); }
.how .n { width: 40px; height: 40px; border-radius: 50%; background: var(--orange); color: var(--navy); font: 800 17px Montserrat, Poppins, sans-serif; display: grid; place-items: center; margin-bottom: 14px; }
.how h3 { color: var(--navy); font-size: 18px; margin-bottom: 6px; }
.how p { color: var(--muted); font-size: 15px; }

.why { background: var(--navy); color: #fff; }
.why .sec-h { color: #fff; }
.why .eyebrow { color: var(--orange); }
.why-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 40px; }
.w { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1); border-radius: var(--r); padding: 28px; }
.w svg { color: var(--mint); margin-bottom: 12px; }
.w h3 { font-size: 17px; margin-bottom: 6px; }
.w p { font-size: 14.5px; color: rgba(255,255,255,.72); }

.faq { max-width: 780px; margin: 36px auto 0; }
.faq details { border-bottom: 1px solid var(--line); padding: 18px 0; }
.faq summary { cursor: pointer; font: 600 16.5px Montserrat, Poppins, sans-serif; color: var(--navy); list-style: none; display: flex; justify-content: space-between; gap: 16px; }
.faq summary::-webkit-details-marker { display: none; }
.faq summary::after { content: "+"; font-size: 24px; line-height: 1; color: var(--orange); }
.faq details[open] summary::after { content: "–"; }
.faq details p { color: var(--muted); margin-top: 10px; font-size: 15.5px; }

.visa { padding-top: 0; padding-bottom: 0; margin-top: 72px; }
.visa-card { max-width: 860px; margin: 0 auto; text-align: center; background: var(--cream); border: 1px solid var(--line); border-radius: var(--r); padding: 44px 36px; }
.visa-card .sec-h { margin-bottom: 16px; }
.visa-card p { color: var(--muted); font-size: 16.5px; max-width: 680px; margin: 0 auto 12px; }
.visa-card .btn { margin-top: 14px; }
.final { background: var(--hero); color: #fff; text-align: center; padding: 64px 0; }
.final h2 { font-size: clamp(26px, 3.6vw, 40px); margin-bottom: 10px; }
.final p { opacity: .9; font-size: 17px; margin-bottom: 26px; }

footer { background: #3A3B3D; color: rgba(255,255,255,.7); padding: 36px 0 96px; font-size: 14px; }
footer .wrap { display: flex; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
footer strong { color: #fff; display: block; margin-bottom: 6px; }
footer .flogo { height: 34px; width: auto; display: block; margin-bottom: 10px; }
footer a { text-decoration: none; }
footer a:hover { color: #fff; }

/* mobile sticky CTA */
.sticky { position: fixed; left: 0; right: 0; bottom: 0; z-index: 60; display: none; gap: 10px; padding: 10px 14px calc(10px + env(safe-area-inset-bottom)); background: #fff; box-shadow: 0 -6px 20px rgba(11,37,69,.12); }
.sticky .btn { flex: 1; padding: 14px 10px; font-size: 15px; }
.sticky .call { background: var(--navy); color: #fff; }
.sticky .btn-primary { box-shadow: none; }

@media (max-width: 980px) {
    .hero .wrap { grid-template-columns: 1fr; gap: 32px; }
    .set-grid { grid-template-columns: repeat(3, 1fr); }
    .how-grid, .why-grid { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
    .wrap { padding: 0 16px; }
    .visa-card { padding: 32px 20px; }
    .hero { padding: 32px 0 48px; }
    .hero .lead { display: none; }
    .hero h1 { margin: 14px 0 4px; }
    .checks { margin: 16px 0 22px; gap: 8px; }
    .checks li { font-size: 15px; }
    .checks li:nth-child(n+3) { display: none; }
    .hero-ctas, .roles-mini { display: none; }
    .set-grid { grid-template-columns: repeat(2, 1fr); }
    section { padding: 52px 0; }
    .top-call .call-txt, .brand .tag { display: none; }
    .sticky { display: flex; }
    .strip .wrap { justify-content: flex-start; }
}
</style>
