<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Http from '@/mixins/Http';
import type { Role } from './roles';
import {
    APPLYING_FROM, OUTSIDE_US_MESSAGE, UNSUPPORTED_VISA_MESSAGE, UNSUPPORTED_VISA_TYPES, VISA_TYPES,
} from '@/config/applicationOptions';

const props = defineProps<{
    roles: Role[];
    /** Title of the role an ad link (?role=pt) preselects. */
    selected?: string;
    /** UTM / gclid values from the landing URL, kept with the application. */
    tracking: Record<string, string>;
}>();

// The API (ApplicationsService::createApplication) accepts PDF / Word up to 2048 KB.
const MAX_RESUME_BYTES = 2 * 1024 * 1024;

const licenseOptions = [
    { value: 'Licensed in New York', label: 'Licensed in NY' },
    { value: 'Licensed in another state', label: 'Other state' },
    { value: 'License in process', label: 'In process' },
];
const experienceOptions = ['New grad / 0–1', '1–3', '3–5', '5+'];
const employmentOptions = ['Full-Time', 'Part-Time', 'Per Diem', 'Open to any'];
const settingOptions = ['Outpatient', 'SNF', 'School', 'Hospital', 'Home Care'];
const areaOptions = ['Manhattan', 'Brooklyn', 'Queens', 'Bronx', 'Staten Island', 'Long Island', 'Westchester', 'Anywhere in NYC'];
const startOptions = ['Immediately', 'Within 2 weeks', 'Within 1 month', '1–3 months'];
const applyingFromOptions = [APPLYING_FROM.inside, APPLYING_FROM.outside];

const form = reactive({
    profession: props.selected ?? '',
    license_status: '',
    first_name: '',
    last_name: '',
    phone: '',
    email: '',
    applying_from: '',
    visa_type: '',
    years_experience: experienceOptions[0],
    employment_type: employmentOptions[0],
    settings: [] as string[],
    city: areaOptions[0],
    start: startOptions[0],
    resume: null as File | null,
});

/** Called by the page when a role card is clicked. */
function pick(title: string) {
    form.profession = title;
    errors.profession = false;
    step.value = 1;
}
defineExpose({ pick });

const step = ref(1);
const submitting = ref(false);
const submitError = ref('');
const resumeNote = ref('');
const errors = reactive({ profession: false, license: false, first: false, phone: false, email: false, applyingFrom: false, resume: false });

// Outside the U.S.: the form stops here and nothing is sent.
const isOutsideUs = computed(() => form.applying_from === APPLYING_FROM.outside);

// A visa type we don't accept (H-1B sponsorship): nothing is sent either.
const isUnsupportedVisa = computed(() => UNSUPPORTED_VISA_TYPES.includes(form.visa_type));

const phoneDigits = computed(() => form.phone.replace(/\D/g, '').replace(/^1/, '').slice(0, 10));

function formatPhone(e: Event) {
    const d = (e.target as HTMLInputElement).value.replace(/\D/g, '').replace(/^1/, '').slice(0, 10);
    form.phone = d.length > 6 ? `(${d.slice(0, 3)}) ${d.slice(3, 6)}-${d.slice(6)}`
        : d.length > 3 ? `(${d.slice(0, 3)}) ${d.slice(3)}` : d;
    errors.phone = false;
}

function validateStep1(): boolean {
    errors.profession = !form.profession;
    errors.license = !form.license_status;
    errors.first = !form.first_name.trim();
    errors.phone = phoneDigits.value.length !== 10;
    errors.email = !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(form.email.trim());
    errors.applyingFrom = !form.applying_from;
    return !(errors.profession || errors.license || errors.first || errors.phone || errors.email || errors.applyingFrom)
        && !isOutsideUs.value;
}

const card = ref<HTMLElement | null>(null);

function next() {
    if (!validateStep1()) return;
    step.value = 2;
    card.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function onResume(e: Event) {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
    if (!/\.(pdf|docx?)$/i.test(file.name)) {
        input.value = '';
        form.resume = null;
        resumeNote.value = 'Please choose a PDF or Word file.';
        return;
    }
    if (file.size > MAX_RESUME_BYTES) {
        input.value = '';
        form.resume = null;
        resumeNote.value = 'File is larger than 2 MB. Choose a smaller file.';
        return;
    }
    form.resume = file;
    resumeNote.value = '';
    errors.resume = false;
}

async function submit() {
    if (!validateStep1()) {
        step.value = 1;
        return;
    }
    if (isUnsupportedVisa.value) return;
    if (!form.resume) {
        errors.resume = true;
        return;
    }

    submitting.value = true;
    submitError.value = '';

    // Same fields as the /apply form (ApplyFormSection.vue). "Available to start" is not a date,
    // so it goes in the message, with where the applicant came from.
    const notes = [
        `Available to start: ${form.start}`,
        'Submitted from: /campaign/booking',
        ...Object.entries(props.tracking).map(([k, v]) => `${k}: ${v}`),
    ];

    const fd = new FormData();
    fd.append('position', form.profession);
    fd.append('name', `${form.first_name.trim()} ${form.last_name.trim()}`.trim());
    fd.append('email', form.email.trim());
    fd.append('phone', phoneDigits.value);
    fd.append('resume', form.resume);
    fd.append('license_status', form.license_status);
    fd.append('years_experience', form.years_experience);
    fd.append('employment_type', form.employment_type);
    if (form.settings.length) fd.append('preferred_setting', form.settings.join(', '));
    if (form.visa_type) fd.append('visa_type', form.visa_type);
    fd.append('city', form.city);
    fd.append('state', 'NY');
    fd.append('message', notes.join('\n'));

    try {
        await Http.post('application', fd);
        // /thank-you/apply fires the Google Ads conversion in GTM.
        router.visit('/thank-you/apply');
    } catch (e) {
        submitError.value = typeof e === 'string' && e
            ? e
            : "We couldn't send your application. Please try again or call (347) 441-4283.";
        submitting.value = false;
    }
}
</script>

<template>
    <div class="bf card" id="form-card" ref="card">
        <h2>Apply for NYC therapy jobs</h2>
        <p class="sub">Takes about 2 minutes. A recruiter calls you back.</p>
        <div class="steps-bar" aria-hidden="true"><i class="on"></i><i :class="{ on: step === 2 }"></i></div>

        <form novalidate @submit.prevent="submit">
            <!-- STEP 1 -->
            <div v-show="step === 1" class="form-step">
                <div class="step-label">Step 1 of 2 · Your profession</div>

                <div class="field" :class="{ bad: errors.profession }">
                    <label>Profession</label>
                    <div v-if="roles.length" class="chips col" role="radiogroup">
                        <template v-for="role in roles" :key="role.id">
                            <input type="radio" name="profession" :id="`bf-role-${role.id}`" :value="role.title"
                                v-model="form.profession" @change="errors.profession = false">
                            <label :for="`bf-role-${role.id}`">{{ role.name }} <b>{{ role.abbr }}</b></label>
                        </template>
                    </div>
                    <p v-else class="none">No open positions right now. Please call (347) 441-4283.</p>
                    <span class="msg">Please choose your profession.</span>
                </div>

                <div class="field" :class="{ bad: errors.license }">
                    <label>License status</label>
                    <div class="chips" role="radiogroup">
                        <template v-for="(opt, i) in licenseOptions" :key="opt.value">
                            <input type="radio" name="license_status" :id="`bf-lic-${i}`" :value="opt.value"
                                v-model="form.license_status" @change="errors.license = false">
                            <label :for="`bf-lic-${i}`">{{ opt.label }}</label>
                        </template>
                    </div>
                    <span class="msg">Please choose your license status.</span>
                </div>

                <div class="field" :class="{ bad: errors.first }">
                    <label for="bf-first">Full name</label>
                    <div class="grid2">
                        <input id="bf-first" v-model="form.first_name" autocomplete="given-name" placeholder="First name"
                            @input="errors.first = false">
                        <input id="bf-last" v-model="form.last_name" autocomplete="family-name" placeholder="Last name">
                    </div>
                    <span class="msg">Please enter your first name.</span>
                </div>

                <div class="grid2">
                    <div class="field" :class="{ bad: errors.phone }">
                        <label for="bf-phone">Mobile phone</label>
                        <input id="bf-phone" :value="form.phone" @input="formatPhone" type="tel" inputmode="tel"
                            autocomplete="tel" placeholder="(555) 555-5555">
                        <span class="msg">Enter a 10-digit phone number.</span>
                    </div>
                    <div class="field" :class="{ bad: errors.email }">
                        <label for="bf-email">Email</label>
                        <input id="bf-email" v-model="form.email" type="email" autocomplete="email" placeholder="you@email.com"
                            @input="errors.email = false">
                        <span class="msg">Enter a valid email.</span>
                    </div>
                </div>

                <div class="field" :class="{ bad: errors.applyingFrom }">
                    <label>Where are you applying from?</label>
                    <div class="chips" role="radiogroup">
                        <template v-for="(opt, i) in applyingFromOptions" :key="opt">
                            <input type="radio" name="applying_from" :id="`bf-from-${i}`" :value="opt"
                                v-model="form.applying_from" @change="errors.applyingFrom = false">
                            <label :for="`bf-from-${i}`">{{ opt }}</label>
                        </template>
                    </div>
                    <span class="msg">Please tell us where you're applying from.</span>
                </div>

                <p v-if="isOutsideUs" class="notice" role="alert">{{ OUTSIDE_US_MESSAGE }}</p>

                <button type="button" class="btn btn-primary btn-block" :disabled="isOutsideUs" @click="next">Continue →</button>
            </div>

            <!-- STEP 2 -->
            <div v-show="step === 2" class="form-step">
                <div class="step-label">Step 2 of 2 · Your preferences</div>
                <div class="grid2">
                    <div class="field">
                        <label for="bf-exp">Years of experience</label>
                        <select id="bf-exp" v-model="form.years_experience">
                            <option v-for="o in experienceOptions" :key="o">{{ o }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="bf-type">Employment type</label>
                        <select id="bf-type" v-model="form.employment_type">
                            <option v-for="o in employmentOptions" :key="o">{{ o }}</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label>Preferred setting <span class="opt">(pick any)</span></label>
                    <div class="chips">
                        <template v-for="(o, i) in settingOptions" :key="o">
                            <input type="checkbox" :id="`bf-set-${i}`" :value="o" v-model="form.settings">
                            <label :for="`bf-set-${i}`">{{ o }}</label>
                        </template>
                    </div>
                </div>

                <div class="grid2">
                    <div class="field">
                        <label for="bf-area">Where do you want to work?</label>
                        <select id="bf-area" v-model="form.city">
                            <option v-for="o in areaOptions" :key="o">{{ o }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="bf-start">Available to start</label>
                        <select id="bf-start" v-model="form.start">
                            <option v-for="o in startOptions" :key="o">{{ o }}</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="bf-visa">Visa type <span class="opt">(optional)</span></label>
                    <select id="bf-visa" v-model="form.visa_type">
                        <option value="">Select visa type</option>
                        <option v-for="o in VISA_TYPES" :key="o">{{ o }}</option>
                    </select>
                    <p v-if="isUnsupportedVisa" class="notice" role="alert">{{ UNSUPPORTED_VISA_MESSAGE }}</p>
                </div>

                <div class="field" :class="{ bad: errors.resume }">
                    <label>Resume</label>
                    <label class="drop" :class="{ has: form.resume }" for="bf-resume">
                        <template v-if="form.resume">✓ {{ form.resume.name }}</template>
                        <template v-else-if="resumeNote">{{ resumeNote }}</template>
                        <template v-else><strong>Upload resume</strong> · PDF or Word, max 2 MB</template>
                    </label>
                    <input type="file" id="bf-resume" accept=".pdf,.doc,.docx" hidden @change="onResume">
                    <span class="msg">Please upload your resume.</span>
                </div>

                <div class="row-btns">
                    <button type="button" class="back" @click="step = 1">← Back</button>
                    <button type="submit" class="btn btn-primary btn-block" :disabled="submitting || isUnsupportedVisa">
                        {{ submitting ? 'Submitting…' : 'Submit Application' }}
                    </button>
                </div>
                <p v-if="submitError" class="err-box" role="alert">{{ submitError }}</p>
            </div>

            <p class="fine">By submitting the application you agree to be contacted by TNY regarding opportunities.</p>
            <div class="secure">
                <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Secure &amp; private</span>
                <span>No spam</span>
            </div>
        </form>
    </div>
</template>

<style>
:where(.bf, .bf *) { box-sizing: border-box; margin: 0; padding: 0; }
</style>

<style scoped>
.card { background: #fff; color: var(--ink); border-radius: 28px; box-shadow: 0 30px 60px rgba(0,0,0,.22); padding: 32px; position: relative; scroll-margin-top: 80px; }
.card h2 { font-family: Montserrat, Poppins, sans-serif; letter-spacing: -.01em; font-weight: 700; color: var(--navy); font-size: 22px; margin-bottom: 4px; }
.card .sub { color: var(--muted); font-size: 14px; margin-bottom: 20px; }
.steps-bar { display: flex; gap: 6px; margin-bottom: 18px; }
.steps-bar i { flex: 1; height: 5px; border-radius: 9px; background: var(--line); transition: background .3s; }
.steps-bar i.on { background: var(--teal); }
.step-label { font-size: 12px; font-weight: 600; color: var(--orange); text-transform: uppercase; letter-spacing: .06em; margin-bottom: 10px; }
.form-step { animation: fade .25s ease; }
@keyframes fade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
.grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
.field > label { font-size: 13px; font-weight: 500; color: var(--ink); }
.field input, .field select { width: 100%; padding: 13px 14px; border: 1.5px solid #DDD8CF; border-radius: 14px; font: 15px Poppins, sans-serif; color: var(--ink); background: #fff; transition: border .15s, box-shadow .15s; appearance: none; }
.field select { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235B6678' stroke-width='2' fill='none'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; padding-right: 36px; }
.field input:focus, .field select:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 4px rgba(36,168,224,.15); }
.field.bad input, .field.bad select { border-color: var(--err); }
.field .msg { display: none; color: var(--err); font-size: 12px; }
.field.bad .msg { display: block; }
.none { font-size: 14px; color: var(--muted); }
.chips { display: flex; flex-wrap: wrap; gap: 8px; position: relative; }
.chips input { position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; }
.chips label { padding: 9px 15px; border: 1.5px solid #DDD8CF; border-radius: 999px; font-size: 13px; font-weight: 600; cursor: pointer; color: var(--ink); transition: all .15s; user-select: none; }
.chips input:checked + label { background: var(--teal-l); border-color: var(--teal); color: var(--teal-d); }
.chips input:focus-visible + label { box-shadow: 0 0 0 4px rgba(15,163,163,.2); }
.chips.col { flex-direction: column; gap: 6px; }
.chips.col label { display: flex; justify-content: space-between; align-items: center; gap: 10px; border-radius: 14px; padding: 11px 14px; font-size: 14px; }
.chips.col label b { flex: none; font: 800 12px Montserrat, Poppins, sans-serif; color: var(--teal-d); background: var(--teal-l); padding: 3px 8px; border-radius: 6px; }
.chips.col input:checked + label b { background: var(--teal); color: #fff; }
.field.bad .chips label { border-color: var(--err); }
.drop { display: block; border: 1.5px dashed #CFC6B8; border-radius: 14px; padding: 14px; text-align: center; font-size: 13px; color: var(--muted); cursor: pointer; background: var(--bg); }
.drop strong { color: var(--orange); }
.drop.has { border-color: var(--teal); background: var(--teal-l); color: var(--teal-d); font-weight: 600; }
.field.bad .drop { border-color: var(--err); }
.opt { font-weight: 400; color: var(--muted); }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; border-radius: 40px; padding: 15px 28px; font: 700 16px Montserrat, Poppins, sans-serif; cursor: pointer; text-decoration: none; transition: transform .15s, background .15s; }
.btn-primary { background: var(--orange); color: var(--navy); box-shadow: 0 8px 20px rgba(255,155,55,.30); }
.btn-primary:hover { background: #F58A1F; transform: translateY(-1px); }
.btn-primary:disabled { opacity: .6; cursor: not-allowed; transform: none; box-shadow: none; }
.btn-block { width: 100%; }
.row-btns { display: flex; gap: 10px; margin-top: 6px; }
.back { background: none; border: 0; color: var(--muted); font-weight: 600; cursor: pointer; padding: 0 8px; white-space: nowrap; }
.notice { margin: 4px 0 14px; padding: 12px 14px; border-radius: 14px; background: rgba(255,155,55,.12); color: var(--ink); font-size: 13.5px; }
.err-box { margin-top: 10px; color: var(--err); font-size: 13px; text-align: center; }
.fine { font-size: 11.5px; color: var(--muted); margin-top: 12px; text-align: center; }
.secure { display: flex; justify-content: center; gap: 16px; margin-top: 10px; font-size: 12px; color: var(--muted); }
.secure span { display: flex; gap: 5px; align-items: center; }
@media (max-width: 640px) {
    .card { padding: 24px 18px; border-radius: 24px; }
    .grid2 { grid-template-columns: 1fr; }
}
</style>
