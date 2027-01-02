@extends('layouts.app')
@section('title', 'Kelola Jadwal Praktik - CeritaKita')
@push('styles')
    @vite('resources/css/pages/kelola-jadwal.css')
@endpush
@section('content')

<section class="schedule-page">
    <div class="schedule-container">
        <header class="schedule-header">
            <a href="{{ route('psikolog.dashboard') }}"
               class="schedule-back">
                <img src="{{ asset('icons/arrow_back.svg') }}"
                     alt="Kembali">
            </a>
            <h1>Kelola Jadwal</h1>
            <p>
                Atur waktu praktik dan ketersediaan
                konsultasi Anda.
            </p>
        </header>
        <main class="schedule-content">
            <div class="schedule-stats">
                <div class="schedule-stat-card">
                    <strong id="total-schedules">0</strong>
                    <span>Jadwal Praktik</span>
                </div>
                <div class="schedule-stat-card">
                    <strong id="total-slots">0</strong>
                    <span>Slot per Minggu</span>
                </div>
            </div>
            <button type="button"
                    class="schedule-add-button"
                    id="add-schedule">
                + Tambah Jadwal Praktik
            </button>
            <h2 class="schedule-section-title">
                Jadwal Praktik Saya
            </h2>
            <div id="schedule-list"
                 class="schedule-list">
            </div>
            <p class="schedule-notice">
                Data jadwal sementara untuk pengujian frontend.
            </p>
        </main>
    </div>
    <dialog id="schedule-modal"
            class="schedule-modal">
        <div class="schedule-modal-header">
            <h2 id="modal-title">
                Tambah Jadwal Praktik
            </h2>
            <button type="button"
                    class="schedule-close"
                    id="close-modal"
                    aria-label="Tutup">
                &times;
            </button>
        </div>
        <form id="schedule-form">
            <label for="schedule-day">
                Hari Praktik
            </label>
            <select id="schedule-day" required>
                <option value="Senin">Senin</option>
                <option value="Selasa">Selasa</option>
                <option value="Rabu">Rabu</option>
                <option value="Kamis">Kamis</option>
                <option value="Jumat">Jumat</option>
                <option value="Sabtu">Sabtu</option>
                <option value="Minggu">Minggu</option>
            </select>
            <div class="schedule-form-row">
                <div>
                    <label for="start-time">
                        Jam Mulai
                    </label>
                    <input type="time"
                           id="start-time"
                           value="08:00"
                           required>
                </div>
                <div>
                    <label for="end-time">
                        Jam Selesai
                    </label>
                    <input type="time"
                           id="end-time"
                           value="12:00"
                           required>
                </div>
            </div>
            <label for="session-duration">
                Durasi Setiap Sesi
            </label>
            <select id="session-duration" required>
                <option value="30">30 menit</option>
                <option value="45">45 menit</option>
                <option value="60" selected>60 menit</option>
                <option value="90">90 menit</option>
                <option value="120">120 menit</option>
            </select>
            <div class="schedule-estimation">
                <span>Estimasi jumlah slot</span>
                <strong id="estimated-slots">
                    4 slot
                </strong>
            </div>
            <p id="schedule-error"
               class="schedule-error"
               role="alert">
            </p>
            <div class="schedule-modal-actions">
                <button type="button"
                        class="schedule-cancel-button"
                        id="cancel-schedule">
                    Batal
                </button>
                <button type="submit"
                        class="schedule-save-button">
                    Simpan Jadwal
                </button>
            </div>
        </form>
    </dialog>
    <dialog id="slot-modal"
            class="schedule-modal">
        <div class="schedule-modal-header">
            <h2>Detail Slot Waktu</h2>
            <button type="button"
                    class="schedule-close"
                    id="close-slot-modal"
                    aria-label="Tutup">
                &times;
            </button>
        </div>
        <p id="slot-description"
           class="slot-description">
        </p>
        <label for="slot-date">
            Tanggal Konsultasi
        </label>
        <input type="date" id="slot-date">
        <div id="slot-list"
             class="slot-list">
        </div>
        <button type="button"
                class="schedule-save-button slot-done-button"
                id="finish-slot-modal">
            Selesai
        </button>
    </dialog>
    <dialog id="delete-modal"
            class="schedule-modal">
        <div class="schedule-modal-header">
            <h2>Hapus Jadwal?</h2>
        </div>
        <p class="slot-description">
            Jadwal praktik beserta slot simulasinya
            akan dihapus.
        </p>
        <div class="schedule-modal-actions">
            <button type="button"
                    id="cancel-delete"
                    class="schedule-cancel-button">
                Batal
            </button>
            <button type="button"
                    id="confirm-delete"
                    class="schedule-delete-confirm">
                Hapus
            </button>
        </div>
    </dialog>
</section>
<script>
    let schedules = [
        {
            id: 1,
            hari: 'Senin',
            jam_mulai: '08:00',
            jam_selesai: '12:00',
            durasi_sesi_menit: 60
        },
        {
            id: 2,
            hari: 'Rabu',
            jam_mulai: '13:00',
            jam_selesai: '16:00',
            durasi_sesi_menit: 60
        }
    ];
    let nextId = 3;
    let editingId = null;
    let deletingId = null;
    let selectedScheduleId = null;
    const days = [
        'Minggu',
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu'
    ];
    const scheduleList =
        document.getElementById('schedule-list');
    const scheduleModal =
        document.getElementById('schedule-modal');
    const slotModal =
        document.getElementById('slot-modal');
    const deleteModal =
        document.getElementById('delete-modal');
    const scheduleForm =
        document.getElementById('schedule-form');
    const dayInput =
        document.getElementById('schedule-day');
    const startInput =
        document.getElementById('start-time');
    const endInput =
        document.getElementById('end-time');
    const durationInput =
        document.getElementById('session-duration');
    const slotDate =
        document.getElementById('slot-date');
    const errorMessage =
        document.getElementById('schedule-error');
    function timeToMinutes(time) {
        const [hours, minutes] =
            time.split(':').map(Number);
        return hours * 60 + minutes;
    }
    function minutesToTime(minutes) {
        const hours = Math.floor(minutes / 60);
        const remaining = minutes % 60;
        return String(hours).padStart(2, '0')
            + ':'
            + String(remaining).padStart(2, '0');
    }
    function countSlots(start, end, duration) {
        const difference =
            timeToMinutes(end) - timeToMinutes(start);
        if (!Number.isFinite(difference)
            || !Number.isFinite(duration)
            || difference <= 0
            || duration <= 0) {
            return 0;
        }
        return Math.floor(difference / duration);
    }
    function renderSchedules() {
        scheduleList.innerHTML = '';
        let totalSlots = 0;
        const sortedSchedules = [...schedules].sort(
            (a, b) => {
                const dayA = (days.indexOf(a.hari) + 6) % 7;
                const dayB = (days.indexOf(b.hari) + 6) % 7;
                return dayA - dayB
                    || timeToMinutes(a.jam_mulai)
                    - timeToMinutes(b.jam_mulai);
            }
        );
        sortedSchedules.forEach(schedule => {
            const slotCount = countSlots(
                schedule.jam_mulai,
                schedule.jam_selesai,
                schedule.durasi_sesi_menit
            );
            totalSlots += slotCount;
            scheduleList.innerHTML += `
                <article class="schedule-card">
                    <div class="schedule-card-header">
                        <div class="schedule-calendar-icon">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="3" y="5"
                                      width="18" height="16"
                                      rx="2"/>
                                <path d="M16 3v4M8 3v4M3 10h18"/>
                            </svg>
                        </div>
                        <div class="schedule-card-heading">
                            <h3>${schedule.hari}</h3>
                            <p>
                                ${schedule.jam_mulai}
                                –
                                ${schedule.jam_selesai} WIB
                            </p>
                        </div>
                        <span class="schedule-status">
                            Aktif
                        </span>
                    </div>
                    <div class="schedule-card-detail">
                        <div>
                            <span>Durasi sesi</span>
                            <strong>
                                ${schedule.durasi_sesi_menit} menit
                            </strong>
                        </div>
                        <div>
                            <span>Jumlah slot</span>
                            <strong>${slotCount} slot</strong>
                        </div>
                    </div>
                    <div class="schedule-card-actions">
                        <button type="button"
                                class="schedule-detail-button"
                                data-action="detail"
                                data-id="${schedule.id}">
                            Lihat Slot
                        </button>
                        <button type="button"
                                class="schedule-edit-button"
                                data-action="edit"
                                data-id="${schedule.id}">
                            Edit
                        </button>
                        <button type="button"
                                class="schedule-delete-button"
                                data-action="delete"
                                data-id="${schedule.id}"
                                aria-label="Hapus jadwal">
                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M3 6h18M8 6V3h8v3"/>
                                <path d="M5 6l1 15h12l1-15"/>
                                <path d="M10 10v7M14 10v7"/>
                            </svg>
                        </button>
                    </div>
                </article>
            `;
        });
        document.getElementById(
            'total-schedules'
        ).textContent = schedules.length;
        document.getElementById(
            'total-slots'
        ).textContent = totalSlots;
        if (schedules.length === 0) {
            scheduleList.innerHTML = `
                <div class="schedule-empty">
                    <h3>Belum ada jadwal praktik</h3>
                    <p>
                        Tambahkan jadwal untuk mulai
                        menyediakan slot konsultasi.
                    </p>
                </div>
            `;
        }
    }
    function updateEstimation() {
        const total = countSlots(
            startInput.value,
            endInput.value,
            Number(durationInput.value)
        );
        document.getElementById(
            'estimated-slots'
        ).textContent = total + ' slot';
    }
    [startInput, endInput, durationInput].forEach(input => {
        input.addEventListener('input', updateEstimation);
        input.addEventListener('change', updateEstimation);
    });
    document.getElementById('add-schedule')
        .addEventListener('click', function () {
            editingId = null;
            scheduleForm.reset();
            errorMessage.textContent = '';
            document.getElementById(
                'modal-title'
            ).textContent = 'Tambah Jadwal Praktik';
            updateEstimation();
            scheduleModal.showModal();
        });
    function editSchedule(id) {
        const schedule =
            schedules.find(item => item.id === id);
        if (!schedule) return;
        editingId = id;
        dayInput.value = schedule.hari;
        startInput.value = schedule.jam_mulai;
        endInput.value = schedule.jam_selesai;
        durationInput.value =
            schedule.durasi_sesi_menit;
        errorMessage.textContent = '';
        document.getElementById(
            'modal-title'
        ).textContent = 'Ubah Jadwal Praktik';
        updateEstimation();
        scheduleModal.showModal();
    }
    scheduleForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const day = dayInput.value;
        const start = startInput.value;
        const end = endInput.value;
        const duration = Number(durationInput.value);
        errorMessage.textContent = '';
        if (timeToMinutes(end) <= timeToMinutes(start)) {
            errorMessage.textContent =
                'Jam selesai harus lebih besar dari jam mulai.';
            return;
        }
        if (countSlots(start, end, duration) === 0) {
            errorMessage.textContent =
                'Waktu praktik tidak mencukupi untuk satu sesi.';
            return;
        }
        const overlapping = schedules.some(schedule => {
            return schedule.id !== editingId
                && schedule.hari === day
                && timeToMinutes(start)
                    < timeToMinutes(schedule.jam_selesai)
                && timeToMinutes(end)
                    > timeToMinutes(schedule.jam_mulai);
        });
        if (overlapping) {
            errorMessage.textContent =
                'Jadwal bertabrakan dengan jadwal yang sudah ada.';
            return;
        }
        const data = {
            id: editingId ?? nextId++,
            hari: day,
            jam_mulai: start,
            jam_selesai: end,
            durasi_sesi_menit: duration
        };
        if (editingId !== null) {
            schedules = schedules.map(schedule => {
                return schedule.id === editingId
                    ? data
                    : schedule;
            });
        } else {
            schedules.push(data);
        }
        scheduleModal.close();
        renderSchedules();
    });
    function buatSlotWaktu(schedule, tanggal) {
        const slots = [];
        const start = timeToMinutes(schedule.jam_mulai);
        const end = timeToMinutes(schedule.jam_selesai);
        const duration = schedule.durasi_sesi_menit;
        for (
            let current = start;
            current + duration <= end;
            current += duration
        ) {
            slots.push({
                jadwal_praktik_id: schedule.id,
                tanggal: tanggal,
                jam_mulai: minutesToTime(current),
                jam_selesai: minutesToTime(current + duration),
                status: 'tersedia',
                ditahan_oleh: null,
                ditahan_sampai: null
            });
        }
        return slots;
    }
    function getNextDate(day) {
        const dateString = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).formatToParts(new Date());
        const parts = Object.fromEntries(
            dateString.map(part => [part.type, part.value])
        );
        const date = new Date(
            `${parts.year}-${parts.month}-${parts.day}T00:00:00Z`
        );
        const targetDay = days.indexOf(day);
        const difference =
            (targetDay - date.getUTCDay() + 7) % 7;
        date.setUTCDate(date.getUTCDate() + difference);
        return date.toISOString().slice(0, 10);
    }
    function showSlots(id) {
        const schedule =
            schedules.find(item => item.id === id);
        if (!schedule) return;
        selectedScheduleId = id;
        slotDate.value = getNextDate(schedule.hari);
        document.getElementById(
            'slot-description'
        ).textContent =
            schedule.hari + ', '
            + schedule.jam_mulai + ' – '
            + schedule.jam_selesai + ' WIB';
        renderSlots();
        slotModal.showModal();
    }
    function renderSlots() {
        const schedule = schedules.find(
            item => item.id === selectedScheduleId
        );
        const slotList =
            document.getElementById('slot-list');
        slotList.innerHTML = '';
        if (!schedule || !slotDate.value) return;
        const date = new Date(
            slotDate.value + 'T00:00:00Z'
        );
        if (days[date.getUTCDay()] !== schedule.hari) {
            slotList.textContent =
                'Jadwal ini hanya tersedia pada hari '
                + schedule.hari + '.';
            return;
        }
        const slots = buatSlotWaktu(
            schedule,
            slotDate.value
        );
        slots.forEach(slot => {
            slotList.innerHTML += `
                <div class="slot-item">
                    <span>
                        ${slot.jam_mulai}
                        –
                        ${slot.jam_selesai}
                    </span>
                    <span class="schedule-status">
                        Tersedia
                    </span>

                </div>
            `;
        });
    }
    slotDate.addEventListener('change', renderSlots);
    function deleteSchedule(id) {
        deletingId = id;
        deleteModal.showModal();
    }
    document.getElementById('confirm-delete')
        .addEventListener('click', function () {
            schedules = schedules.filter(
                schedule => schedule.id !== deletingId
            );
            deletingId = null;
            deleteModal.close();
            renderSchedules();
        });
    scheduleList.addEventListener('click', function (event) {
        const button =
            event.target.closest('[data-action]');
        if (!button) return;
        const id = Number(button.dataset.id);
        switch (button.dataset.action) {
            case 'detail':
                showSlots(id);
                break;
            case 'edit':
                editSchedule(id);
                break;
            case 'delete':
                deleteSchedule(id);
                break;
        }
    });
    document.getElementById('close-modal')
        .addEventListener('click', () => scheduleModal.close());
    document.getElementById('cancel-schedule')
        .addEventListener('click', () => scheduleModal.close());
    document.getElementById('close-slot-modal')
        .addEventListener('click', () => slotModal.close());
    document.getElementById('finish-slot-modal')
        .addEventListener('click', () => slotModal.close());
    document.getElementById('cancel-delete')
        .addEventListener('click', () => deleteModal.close());
    renderSchedules();
</script>

@endsection