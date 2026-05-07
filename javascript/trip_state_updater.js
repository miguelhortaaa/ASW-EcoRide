// Update trip states
document.addEventListener('DOMContentLoaded', function() {
    // Run trip state updates when page loads
    updateTripStates();
    
    // Then check every 60 seconds (60000 milliseconds)
    setInterval(updateTripStates, 60000);
});

function updateTripStates() {
    fetch('update_trip_states.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.updated && (data.updated.a_decorrer || data.updated.concluido)) {
                    console.log('Trip states updated:', data.updated);
                    
                    // If any trips were updated, refresh notifications
                    if (typeof checkNewNotifications === 'function') {
                        checkNewNotifications();
                    }
                }
            } else {
                console.error('Error updating trip states:', data.error);
            }
        })
        .catch(error => {
            console.error('Error updating trip states:', error);
        });
}