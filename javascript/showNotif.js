function showNotification(message, isSuccess = true) {
    const container = document.getElementById('notification-container');
    const notification = document.createElement('div');
    notification.classList.add('notification');
    if (!isSuccess) {
        notification.style.backgroundColor = '#f44336'; /* Red for error */
    }
    notification.textContent = message;
    container.appendChild(notification);

    // Show notification
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);

    // Hide and remove notification after a delay
    setTimeout(() => {
        notification.classList.remove('show');
        notification.classList.add('hide');
        setTimeout(() => {
            container.removeChild(notification);
        }, 300); // Wait for the fade-out
    }, 3000); // Display for 3 seconds
}