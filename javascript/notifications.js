$(document).ready(function() {
        markChatNotificationsAsRead();

        // Load notifications when dropdown is shown
        $('#notificationsDropdown').on('click', function() {
            // markChatNotificationsAsRead();
            loadNotifications();
        });

        // Poll for new notifications every 60 seconds
        setInterval(checkNewNotifications, 100);
        setInterval(markChatNotificationsAsRead, 50);
        
        // Initial check for notifications
        checkNewNotifications();
    });

    function markChatNotificationsAsRead() {
        if (window.location.pathname.includes('chat.php')) {
            // Get current chat context from localStorage
            const viagemId = localStorage.getItem('viagem_id');
            const reservaId = localStorage.getItem('reserva_id');
            const currentChatParticipant = localStorage.getItem('current_chat_participant');
            // console.log('viagemId:', viagemId);
            // console.log('reservaId:', reservaId);
            // console.log('currentChatParticipant:', currentChatParticipant);
            if (viagemId || reservaId) {
                $.ajax({
                    url: 'markChatNotificationsRead.php',
                    type: 'POST',
                    data: {
                        viagem_id: viagemId,
                        reserva_id: reservaId,
                        current_chat_participant: currentChatParticipant
                    },
                    success: function(response) {
                        console.log('Marked chat notifications as read:', response);
                    }
                });
            }
        }
    }

    // function isCurrentChatNotification(notification) {
    //     if (!window.location.pathname.includes('chat.php') || 
    //         !notification.link.includes('chat.php')) {
    //         return false;
    //     }
        
    //     const currentViagemId = localStorage.getItem('viagem_id');
    //     const currentReservaId = localStorage.getItem('reserva_id');
    //     const currentParticipant = localStorage.getItem('current_chat_participant');
        
    //     // Check trip/reserva match AND participant match
    //     return (
    //         (notification.trip_id && notification.trip_id == currentViagemId && 
    //         notification.user2_id == currentParticipant) ||
    //         (notification.reserva_id && notification.reserva_id == currentReservaId && 
    //         notification.user2_id == currentParticipant)
    //     );
    // }
    // // Usage:
    // const isCurrentChat = isCurrentChatNotification(notification);

    // Modify the loadNotifications function to handle chat links
    function loadNotifications() {

        markChatNotificationsAsRead();

        $.ajax({
            url: 'fetchNotifications.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                const dropdown = $('.notification-dropdown');
                dropdown.empty();
                
                if (data.length === 0) {
                    dropdown.append('<li class="notification-item"><div class="notification-message">Não há notificações</div></li>');
                    return;
                }
                
                data.forEach(notification => {

                    const currentChatParticipant = localStorage.getItem('current_chat_participant');

                    const isCurrentChat = window.location.pathname.includes('chat.php') && 
                                        notification.link.includes('chat.php') &&
                                        (
                                            (notification.trip_id && notification.trip_id == localStorage.getItem('viagem_id')) ||
                                            (notification.reserva_id && notification.reserva_id == localStorage.getItem('reserva_id'))
                                        ) &&
                                        notification.user2_id == currentChatParticipant;
                    console.log('window.location.pathname:', window.location.pathname);
                    console.log('notification.link:', notification.link);
                    console.log('isCurrentChat:', isCurrentChat);
                    console.log('currentChatParticipant:', currentChatParticipant);
                    console.log('notification.user2_id:', notification.user2_id);

                    const item = $(`
                        <li class="notification-item ${notification.is_read || isCurrentChat ? '' : 'unread'}" data-id="${notification.id}" data-trip-id="${notification.trip_id || ''}" data-reserva-id="${notification.reserva_id || ''}">
                            <div class="notification-message">${notification.message}</div>
                            <div class="notification-time">${notification.time_ago}</div>
                        </li>
                    `);
                    
                    if (notification.link) {
                        item.click(function(e) {
                            e.preventDefault(); // Prevent default link behavior
                            
                            // First mark as read
                            $.ajax({
                                url: 'markNotificationRead.php',
                                type: 'POST',
                                data: { notification_id: notification.id }
                            })
                            .done(function() {
                                // Update UI immediately
                                $(`[data-id="${notification.id}"]`).removeClass('unread');
                                
                                // Then handle the click action
                                handleNotificationClick(notification);
                            })
                            .fail(function(jqXHR, textStatus, errorThrown) {
                                console.error("Error marking notification as read:", textStatus, errorThrown);
                                // Still proceed with the click action even if marking read fails
                                handleNotificationClick(notification);
                            });
                        });
                    } else {
                        item.click(function() {
                            markAsRead(notification.id);
                        });
                    }
                    
                    dropdown.append(item);
                });
            },
            error: function() {
                $('.notification-dropdown').html('<li class="notification-item">Erro ao carregar notificações</li>');
            }
        });
    }

    // Add this new function to handle notification clicks
    function handleNotificationClick(notification) {
        if (notification.link.includes('chat.php')) {
            // Clear existing trip/reserva IDs from localStorage
            localStorage.removeItem('viagem_id');
            localStorage.removeItem('reserva_id');

            console.log(notification.context_type);

            // Set the appropriate ID based on what's available in the notification
            if (notification.context_type === 'reservation') {
                localStorage.setItem('reserva_id', notification.reserva_id);
            } else if (notification.context_type === 'trip') {
                localStorage.setItem('viagem_id', notification.trip_id);
            }
            
            // Navigate to chat page
            window.location.href = notification.link;
        } else {
            // For other notification types, just follow the link
            window.location.href = notification.link;
        }
    }

    function checkNewNotifications() {
        $.ajax({
            url: 'fetchNotifications.php',
            type: 'GET',
            data: { check_new: true },
            dataType: 'json',
            success: function(data) {
                markChatNotificationsAsRead();
                $('#notificationCount').text(data.unread_count > 0 ? data.unread_count : '');
            }
        });
    }

    function markAsRead(notificationId) {
        $.ajax({
            url: 'markNotificationRead.php',
            type: 'POST',
            data: { notification_id: notificationId },
            success: function() {
                $(`[data-id="${notificationId}"]`).removeClass('unread');
                checkNewNotifications();
            }
        });
    }