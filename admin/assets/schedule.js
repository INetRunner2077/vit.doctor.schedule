/**
 * Расписание врача — управление недельным шаблоном
 */
(function() {
    'use strict';

    var DAY_NAMES = {
        1: 'Понедельник',
        2: 'Вторник',
        3: 'Среда',
        4: 'Четверг',
        5: 'Пятница',
        6: 'Суббота',
        7: 'Воскресенье'
    };

    var API_BASE = 'vit.doctor:schedule.Schedule';  // module=vit.doctor.schedule, controller=Schedule (capital S for PSR-4)

    function getSessid() {
        return typeof BX !== 'undefined' && BX.bitrix_sessid ? BX.bitrix_sessid() : '';
    }

    function apiCall(action, params) {
        params = params || {};
        var actionStr = API_BASE + '.' + action;
        var url = '/bitrix/services/main/ajax.php?action=' + encodeURIComponent(actionStr) + '&sessid=' + encodeURIComponent(getSessid()) + '&admin_section=Y';

        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(params).toString()
        }).then(function(r) { return r.json(); });
    }

    function showMessage(text, type) {
        type = type || 'info';
        var el = document.getElementById('vds-message');
        if (el) {
            el.textContent = text;
            el.className = 'vds-schedule__message vds-schedule__message--' + type;
            el.style.display = text ? 'block' : 'none';
        }
    }

    function setButtonsLoading(loading) {
        var saveBtn = document.getElementById('vds-save-btn');
        var genBtn = document.getElementById('vds-generate-btn');
        if (saveBtn) saveBtn.disabled = loading;
        if (genBtn) genBtn.disabled = loading;
    }

    function loadDoctors() {
        apiCall('doctorGet').then(function(res) {
            if (res.status === 'error') {
                showMessage(res.errors && res.errors[0] ? res.errors[0].message : 'Ошибка загрузки врачей', 'error');
                return;
            }
            var data = res.data || {};
            var doctors = data.doctors || [];
            var doctorId = data.doctorId || 0;
            var select = document.getElementById('vds-doctor-select');
            var row = document.querySelector('.vds-schedule__doctor-row');
            var selectMsg = row && row.getAttribute('data-select-msg') ? row.getAttribute('data-select-msg') : '— Выберите врача —';
            if (!select) return;

            select.innerHTML = '<option value="0">' + selectMsg + '</option>';
            for (var i = 0; i < doctors.length; i++) {
                var opt = document.createElement('option');
                opt.value = doctors[i].id;
                opt.textContent = doctors[i].name;
                if (doctors[i].id === doctorId) opt.selected = true;
                select.appendChild(opt);
            }
        });
    }

    function saveDoctor() {
        var select = document.getElementById('vds-doctor-select');
        if (!select) return;
        var doctorId = parseInt(select.value, 10) || 0;

        var btn = document.getElementById('vds-doctor-save-btn');
        if (btn) btn.disabled = true;

        apiCall('doctorSave', { doctorId: doctorId }).then(function(res) {
            if (btn) btn.disabled = false;
            if (res.status === 'error') {
                showMessage(res.errors && res.errors[0] ? res.errors[0].message : 'Ошибка сохранения', 'error');
                return;
            }
            var data = res.data || {};
            if (data.success === false && data.error) {
                showMessage(data.error, 'error');
                return;
            }
            showMessage('Врач сохранён', 'success');
            loadSchedule();
        }).catch(function() {
            if (btn) btn.disabled = false;
            showMessage('Ошибка сохранения', 'error');
        });
    }

    function buildRow(dayNum, data) {
        data = data || {};
        var checked = data.timeStart && data.timeEnd ? ' checked' : '';
        var timeStart = data.timeStart || '';
        var timeEnd = data.timeEnd || '';
        var duration = data.duration || 30;

        return '<tr data-day="' + dayNum + '">' +
            '<td class="vds-schedule__day-name">' + DAY_NAMES[dayNum] + '</td>' +
            '<td><input type="checkbox" class="vds-schedule__work-day" ' + checked + '></td>' +
            '<td><input type="time" class="vds-schedule__time-start" value="' + timeStart + '"></td>' +
            '<td><input type="time" class="vds-schedule__time-end" value="' + timeEnd + '"></td>' +
            '<td><input type="number" class="vds-schedule__duration" min="5" max="120" value="' + duration + '"></td>' +
            '</tr>';
    }

    function loadSchedule() {
        setButtonsLoading(true);
        showMessage('Загрузка...', 'info');

        apiCall('weekGet').then(function(res) {
            setButtonsLoading(false);
            if (res.status === 'error') {
                showMessage(res.errors && res.errors[0] ? res.errors[0].message : 'Ошибка загрузки', 'error');
                return;
            }

            var data = res.data || {};
            var days = data.days || {};
            var tbody = document.getElementById('vds-schedule-tbody');
            if (!tbody) return;

            tbody.innerHTML = '';
            for (var i = 1; i <= 7; i++) {
                tbody.insertAdjacentHTML('beforeend', buildRow(i, days[i]));
            }

            showMessage('');
            bindRowEvents();
        }).catch(function() {
            setButtonsLoading(false);
            showMessage('Ошибка загрузки', 'error');
        });
    }

    function collectDays() {
        var rows = document.querySelectorAll('#vds-schedule-tbody tr');
        var days = [];
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var dayNum = parseInt(row.getAttribute('data-day'), 10);
            var workDay = row.querySelector('.vds-schedule__work-day');
            var timeStart = row.querySelector('.vds-schedule__time-start');
            var timeEnd = row.querySelector('.vds-schedule__time-end');
            var duration = row.querySelector('.vds-schedule__duration');

            var timeStartVal = workDay && workDay.checked ? (timeStart && timeStart.value) : '';
            var timeEndVal = workDay && workDay.checked ? (timeEnd && timeEnd.value) : '';
            var durationVal = duration && duration.value ? parseInt(duration.value, 10) : 30;
            if (durationVal < 5) durationVal = 5;
            if (durationVal > 120) durationVal = 120;

            days.push({
                dayOfWeek: dayNum,
                timeStart: timeStartVal || '',
                timeEnd: timeEndVal || '',
                duration: durationVal
            });
        }
        return days;
    }

    function generateSlots() {
        var days = collectDays();
        setButtonsLoading(true);
        showMessage('Генерация слотов...', 'info');

        apiCall('generate', {
            data: JSON.stringify({ days: days })
        }).then(function(res) {
            setButtonsLoading(false);
            if (res.status === 'error') {
                showMessage(res.errors && res.errors[0] ? res.errors[0].message : 'Ошибка генерации', 'error');
                return;
            }

            var data = res.data || {};
            if (data.success === false && data.error) {
                showMessage(data.error, 'error');
                return;
            }

            if (data.count > 0) {
                showMessage('Создано слотов на неделю: ' + data.count, 'success');
            } else {
                showMessage('Создано 0 слотов. Проверьте адреса врача и настройки расписания.', 'error');
            }
        }).catch(function() {
            setButtonsLoading(false);
            showMessage('Ошибка генерации', 'error');
        });
    }

    function bindRowEvents() {
        var rows = document.querySelectorAll('#vds-schedule-tbody tr');
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var workDay = row.querySelector('.vds-schedule__work-day');
            var timeStart = row.querySelector('.vds-schedule__time-start');
            var timeEnd = row.querySelector('.vds-schedule__time-end');

            if (workDay) {
                workDay.addEventListener('change', function() {
                    var r = this.closest('tr');
                    var ts = r.querySelector('.vds-schedule__time-start');
                    var te = r.querySelector('.vds-schedule__time-end');
                    if (this.checked && !ts.value) ts.value = '09:00';
                    if (this.checked && !te.value) te.value = '18:00';
                    if (!this.checked) { ts.value = ''; te.value = ''; }
                });
            }
        }
    }

    function init() {
        var genBtn = document.getElementById('vds-generate-btn');
        var doctorSaveBtn = document.getElementById('vds-doctor-save-btn');

        if (genBtn) genBtn.addEventListener('click', generateSlots);
        if (doctorSaveBtn) doctorSaveBtn.addEventListener('click', saveDoctor);

        loadDoctors();
        loadSchedule();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
