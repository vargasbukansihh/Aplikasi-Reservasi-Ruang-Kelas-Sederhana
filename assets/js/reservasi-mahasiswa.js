(function () {
  'use strict';

  var form = document.getElementById('form-reservasi');
  var modalForm = document.getElementById('modal-reservasi');
  var deleteModal = document.getElementById('modal-hapus-reservasi');
  var deleteIdField = document.getElementById('hapus-id-reservasi');
  var deleteSummary = document.getElementById('hapus-ringkasan-reservasi');
  var timeError = document.getElementById('err-jam-reservasi');
  var modalTitle = document.getElementById('judul-modal-reservasi');
  var actionField = document.getElementById('field-action');
  var reservationIdField = document.getElementById('field-id-reservasi');
  var submitButton = document.getElementById('btn-simpan-reservasi');
  var roomField = document.getElementById('field-ruang');
  var dateField = document.getElementById('field-tanggal');
  var startField = document.getElementById('field-jam-mulai');
  var startFeedback = document.getElementById('feedback-jam-mulai');
  var endField = document.getElementById('field-jam-selesai');
  var purposeField = document.getElementById('field-keperluan');

  function updateTimeConstraints() {
    startField.min = dateField.value === dateField.dataset.today
      ? dateField.dataset.currentTime
      : '';
    startField.max = endField.value;
    endField.min = startField.value;
  }

  function clearFormValidation() {
    [roomField, dateField, startField, endField, purposeField].forEach(function (field) {
      field.classList.remove('is-invalid');
    });
    timeError.classList.remove('d-block');
  }

  function validateReservation() {
    clearFormValidation();
    var isValid = true;
    var startTimeIsPast = dateField.value === dateField.dataset.today
      && startField.value
      && startField.value <= dateField.dataset.currentTime;

    [roomField, dateField, startField, endField, purposeField].forEach(function (field) {
      if (!field.checkValidity() || (field === startField && startTimeIsPast)) {
        field.classList.add('is-invalid');
        if (field === startField) {
          if (startTimeIsPast) {
            startFeedback.textContent = 'Jam mulai harus setelah waktu saat ini.';
          } else if (startField.value && endField.value && startField.value >= endField.value) {
            startFeedback.textContent = 'Jam mulai harus lebih awal dari jam selesai.';
          } else {
            startFeedback.textContent = 'Pilih jam mulai.';
          }
        }
        isValid = false;
      }
    });

    if (purposeField.value.trim().length < 3) {
      purposeField.classList.add('is-invalid');
      isValid = false;
    }
    if (startField.value && endField.value && startField.value >= endField.value) {
      startField.classList.add('is-invalid');
      timeError.classList.add('d-block');
      isValid = false;
    }
    if (!isValid) {
      var firstInvalid = form.querySelector('.is-invalid');
      if (firstInvalid) {
        firstInvalid.focus();
      }
    }
    return isValid;
  }

  function parseQueryParameters() {
    if (actionField.value === 'update') {
      return false;
    }

    var params = new URLSearchParams(window.location.search);
    var room = params.get('ruang');
    var date = params.get('tanggal');
    var time = params.get('jam');
    if (!room && !date && !time) {
      return false;
    }

    if (room && Array.prototype.some.call(roomField.options, function (option) {
      return option.value === room;
    })) {
      roomField.value = room;
    }
    if (date) {
      dateField.value = date;
    }
    if (time) {
      var times = time.split(/[–-]/);
      if (times.length === 2) {
        startField.value = times[0].trim();
        endField.value = times[1].trim();
      }
    }
    updateTimeConstraints();
    return true;
  }

  function prepareNewReservation() {
    form.reset();
    actionField.value = 'create';
    reservationIdField.value = '';
    modalTitle.textContent = 'Ajukan Reservasi';
    submitButton.textContent = 'Ajukan Reservasi';
    clearFormValidation();
    updateTimeConstraints();
  }

  function prepareReservationEdit(data) {
    form.reset();
    actionField.value = 'update';
    reservationIdField.value = data.id || '';
    roomField.value = data.room || '';
    dateField.value = data.date || '';
    startField.value = data.start || '';
    endField.value = data.end || '';
    purposeField.value = data.purpose || '';
    modalTitle.textContent = 'Ubah Reservasi';
    submitButton.textContent = 'Simpan Perubahan';
    clearFormValidation();
    updateTimeConstraints();
  }

  document.getElementById('btn-ajukan-reservasi').addEventListener('click', function () {
    prepareNewReservation();
  });

  document.getElementById('tabel-reservasi').addEventListener('click', function (event) {
    var editButton = event.target.closest('[data-reservation-edit]');
    if (editButton) {
      prepareReservationEdit(editButton.dataset);
      window.AppModal.show(modalForm, editButton);
      return;
    }

    var deleteButton = event.target.closest('[data-reservation-delete]');
    if (deleteButton) {
      deleteIdField.value = deleteButton.dataset.id || '';
      deleteSummary.textContent = [
        deleteButton.dataset.room,
        deleteButton.dataset.date
      ].filter(Boolean).join(' · ');
      window.AppModal.show(deleteModal, deleteButton);
    }
  });

  form.addEventListener('submit', function (event) {
    if (!validateReservation()) {
      event.preventDefault();
      return;
    }
  });

  [roomField, dateField, startField, endField, purposeField].forEach(function (field) {
    field.addEventListener('input', function () {
      field.classList.remove('is-invalid');
      if (field === startField || field === endField) {
        timeError.classList.remove('d-block');
        startField.classList.remove('is-invalid');
        endField.classList.remove('is-invalid');
        updateTimeConstraints();
      }
    });
    field.addEventListener('change', function () {
      field.classList.remove('is-invalid');
      if (field === startField || field === endField) {
        timeError.classList.remove('d-block');
        startField.classList.remove('is-invalid');
        endField.classList.remove('is-invalid');
      }
      updateTimeConstraints();
    });
  });

  modalForm.addEventListener('modal:shown', function () {
    roomField.focus();
  });
  modalForm.addEventListener('modal:hidden', clearFormValidation);

  var shouldOpenModal = parseQueryParameters();
  if (actionField.value === 'update') {
    modalTitle.textContent = 'Ubah Reservasi';
    submitButton.textContent = 'Simpan Perubahan';
  }
  updateTimeConstraints();
  if (window.reopenReservationModal || shouldOpenModal) {
    window.AppModal.show(modalForm, document.getElementById('btn-ajukan-reservasi'));
  }
})();
