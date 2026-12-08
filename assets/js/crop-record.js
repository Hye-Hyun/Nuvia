const recordType = document.querySelector('#record-type');
const measurementFields = document.querySelector('#record-measurement-fields');
const recordTitle = document.querySelector('[name="title"]');

if (recordType && measurementFields && recordTitle) {
    const updateRecordFields = () => {
        const isMeasurement = recordType.value === 'measurement';
        measurementFields.hidden = !isMeasurement;
        measurementFields.disabled = !isMeasurement;
        recordTitle.placeholder = recordType.value === 'other' ? '예: 가지치기, 영양제 공급' : '';
    };

    recordType.addEventListener('change', updateRecordFields);
    updateRecordFields();
}
