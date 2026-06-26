window.clearForm = function () {
    const totalAmount = document.getElementById('total_amount');
    const peopleCount = document.getElementById('people_count');
    const resultArea = document.getElementById('result-area');

    if (totalAmount) {
        totalAmount.value = '';
        totalAmount.classList.remove('border-red-500', 'bg-red-50');
        totalAmount.classList.add('border-gray-300');
    }

    if (peopleCount) {
        peopleCount.value = '';
        peopleCount.classList.remove('border-red-500', 'bg-red-50');
        peopleCount.classList.add('border-gray-300');
    }

    if (resultArea) {
        resultArea.style.display = 'none';
    }

    document.querySelectorAll('.error-message').forEach((element) => {
        element.style.display = 'none';
    });
};
