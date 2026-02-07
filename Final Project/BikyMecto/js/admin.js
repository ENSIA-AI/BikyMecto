document.addEventListener('DOMContentLoaded', () => {
    const loginView = document.getElementById('adminLoginView');
    const dashboardView = document.getElementById('adminDashboardView');
    const loginForm = document.getElementById('adminLoginForm');
    const loginButton = document.getElementById('adminLoginButton');
    const loginStatus = document.getElementById('adminLoginStatus');
    const adminUserLabel = document.getElementById('adminUserLabel');
    const logoutButton = document.getElementById('adminLogoutButton');

    const commentsTableBody = document.querySelector('#adminCommentsTable tbody');
    const messagesTableBody = document.querySelector('#adminMessagesTable tbody');
    const bikesTableBody = document.querySelector('#adminBikesTable tbody');

    const ADMIN_SESSION_KEY = 'bikymecto_admin_session';
    const LOGIN_API = '../php/admin_login.php';
    const DATA_API = '../php/admin_data.php';

    const getAdminSession = () => {
        const raw = localStorage.getItem(ADMIN_SESSION_KEY);
        if (!raw) return null;
        try {
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    };

    const setAdminSession = (admin) => {
        localStorage.setItem(ADMIN_SESSION_KEY, JSON.stringify({
            admin,
            loggedInAt: Date.now()
        }));
    };

    const clearAdminSession = () => {
        localStorage.removeItem(ADMIN_SESSION_KEY);
    };

    const updateViewFromSession = () => {
        const session = getAdminSession();
        if (session && session.admin) {
            loginView.style.display = 'none';
            dashboardView.style.display = 'block';
            adminUserLabel.textContent = `${session.admin.fullname || session.admin.email} (${session.admin.role || 'Admin'})`;
            loadAdminData();
            // Initialize bike modal after dashboard is shown
            setTimeout(() => {
                initBikeModal();
            }, 100);
        } else {
            loginView.style.display = 'block';
            dashboardView.style.display = 'none';
        }
    };

    const renderComments = (comments) => {
        commentsTableBody.innerHTML = '';
        if (!comments.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 5;
            cell.textContent = 'No comments yet.';
            row.appendChild(cell);
            commentsTableBody.appendChild(row);
            return;
        }

        comments.forEach((comment) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${comment.comment_id}</td>
                <td>${comment.name}</td>
                <td>${comment.message}</td>
                <td>${comment.created_at}</td>
                <td>
                    <button type="button" class="admin-btn-small admin-btn-danger" data-action="delete-comment" data-id="${comment.comment_id}">
                        Delete
                    </button>
                </td>
            `;
            commentsTableBody.appendChild(row);
        });
    };

    const renderMessages = (messages) => {
        messagesTableBody.innerHTML = '';
        if (!messages.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.textContent = 'No contact messages yet.';
            row.appendChild(cell);
            messagesTableBody.appendChild(row);
            return;
        }

        messages.forEach((msg) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${msg.message_id}</td>
                <td>${msg.name}</td>
                <td>${msg.email}</td>
                <td>${msg.subject}</td>
                <td>${msg.message}</td>
                <td>${msg.created_at}</td>
                <td>
                    <button type="button" class="admin-btn-small admin-btn-danger" data-action="delete-message" data-id="${msg.message_id}">
                        Delete
                    </button>
                </td>
            `;
            messagesTableBody.appendChild(row);
        });
    };

    const renderBikes = (bikes) => {
        bikesTableBody.innerHTML = '';
        if (!bikes.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 7;
            cell.textContent = 'No bikes yet.';
            row.appendChild(cell);
            bikesTableBody.appendChild(row);
            return;
        }

        bikes.forEach((bike) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${bike.bike_id}</td>
                <td>${bike.bike_type || 'N/A'}</td>
                <td>${bike.status_bike || 'N/A'}</td>
                <td>$${parseFloat(bike.price_per_hour || 0).toFixed(2)}</td>
                <td>${(bike.description || '').substring(0, 50)}${(bike.description || '').length > 50 ? '...' : ''}</td>
                <td>${bike.photo || 'N/A'}</td>
                <td>
                    <button type="button" class="admin-btn-small" data-action="edit-bike" data-id="${bike.bike_id}" style="background-color: var(--main-green); color: white; margin-right: 0.5rem;">Edit</button>
                    <button type="button" class="admin-btn-small admin-btn-danger" data-action="delete-bike" data-id="${bike.bike_id}">Delete</button>
                </td>
            `;
            bikesTableBody.appendChild(row);
        });
    };

    const loadAdminData = () => {
        fetch(DATA_API, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Failed to load admin data.');
                    return;
                }
                renderComments(data.comments || []);
                renderMessages(data.messages || []);
                renderBikes(data.bikes || []);
            })
            .catch(() => {
                alert('Network error while loading admin data.');
            });
    };

    if (loginForm) {
        loginForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(loginForm);
            const email = String(formData.get('email') || '').trim();
            const password = String(formData.get('password') || '').trim();

            if (!email || !password) {
                loginStatus.textContent = 'Please enter email and password.';
                loginStatus.classList.add('admin-status--error');
                return;
            }

            loginButton.disabled = true;
            loginStatus.textContent = 'Signing in...';
            loginStatus.classList.remove('admin-status--error');

            fetch(LOGIN_API, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email, password })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success || !data.admin) {
                        loginStatus.textContent = data.message || 'Login failed.';
                        loginStatus.classList.add('admin-status--error');
                        loginButton.disabled = false;
                        return;
                    }
                    setAdminSession(data.admin);
                    loginForm.reset();
                    loginStatus.textContent = '';
                    loginButton.disabled = false;
                    updateViewFromSession();
                })
                .catch(() => {
                    loginStatus.textContent = 'Network error. Please try again.';
                    loginStatus.classList.add('admin-status--error');
                    loginButton.disabled = false;
                });
        });
    }

    if (logoutButton) {
        logoutButton.addEventListener('click', () => {
            clearAdminSession();
            updateViewFromSession();
        });
    }

    commentsTableBody.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        const action = target.dataset.action;
        const id = target.dataset.id;
        if (action === 'delete-comment' && id) {
            if (!confirm('Delete this comment?')) return;
            fetch(DATA_API, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete_comment',
                    comment_id: Number(id)
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Failed to delete comment.');
                        return;
                    }
                    loadAdminData();
                })
                .catch(() => {
                    alert('Network error while deleting comment.');
                });
        }
    });

    messagesTableBody.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        const action = target.dataset.action;
        const id = target.dataset.id;
        if (action === 'delete-message' && id) {
            if (!confirm('Delete this message?')) return;
            fetch(DATA_API, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    action: 'delete_message',
                    message_id: Number(id)
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Failed to delete message.');
                        return;
                    }
                    loadAdminData();
                })
                .catch(() => {
                    alert('Network error while deleting message.');
                });
        }
    });

    // Bike management - initialize after DOM is ready and dashboard is shown
    let bikeModal, bikeForm, addBikeButton, cancelBikeButton, bikeModalTitle, bikeModalMessage;
    let editingBikeId = null;

    const initBikeModal = () => {
        bikeModal = document.getElementById('bikeModal');
        bikeForm = document.getElementById('bikeForm');
        addBikeButton = document.getElementById('addBikeButton');
        cancelBikeButton = document.getElementById('cancelBikeButton');
        bikeModalTitle = document.getElementById('bikeModalTitle');
        bikeModalMessage = document.getElementById('bikeModalMessage');

        if (!bikeModal || !bikeForm || !addBikeButton) {
            console.warn('Bike modal elements not found, will retry after dashboard loads');
            return false;
        }

        if (addBikeButton) {
            addBikeButton.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                openBikeModal();
            });
        }

        if (cancelBikeButton) {
            cancelBikeButton.addEventListener('click', (e) => {
                e.preventDefault();
                closeBikeModal();
            });
        }

        // Close modal when clicking outside
        if (bikeModal) {
            bikeModal.addEventListener('click', (e) => {
                if (e.target === bikeModal) {
                    closeBikeModal();
                }
            });
        }

        if (bikeForm) {
            bikeForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const formData = new FormData(bikeForm);
                const bikeData = {
                    bike_type: (formData.get('bike_type') || '').trim(),
                    status_bike: formData.get('status_bike') || 'Available',
                    price_per_hour: parseFloat(formData.get('price_per_hour')) || 0,
                    description: (formData.get('description') || '').trim(),
                    photo: (formData.get('photo') || '').trim() || null
                };

                if (!bikeData.bike_type) {
                    if (bikeModalMessage) {
                        bikeModalMessage.textContent = 'Bike type is required.';
                        bikeModalMessage.style.color = 'var(--destructive)';
                    }
                    return;
                }

                const action = editingBikeId ? 'update_bike' : 'add_bike';
                if (editingBikeId) {
                    bikeData.bike_id = editingBikeId;
                }

                fetch(DATA_API, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        ...bikeData
                    })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success) {
                            if (bikeModalMessage) {
                                bikeModalMessage.textContent = data.message || 'Failed to save bike.';
                                bikeModalMessage.style.color = 'var(--destructive)';
                            }
                            return;
                        }
                        closeBikeModal();
                        loadAdminData();
                    })
                    .catch(() => {
                        if (bikeModalMessage) {
                            bikeModalMessage.textContent = 'Network error while saving bike.';
                            bikeModalMessage.style.color = 'var(--destructive)';
                        }
                    });
            });
        }

        return true;
    };

    const openBikeModal = (bike = null) => {
        if (!bikeModal || !bikeForm || !bikeModalTitle) {
            console.error('Bike modal elements not found');
            if (!initBikeModal()) {
                alert('Modal not ready. Please refresh the page.');
                return;
            }
        }
        
        editingBikeId = bike ? bike.bike_id : null;
        if (bikeModalTitle) {
            bikeModalTitle.textContent = editingBikeId ? 'Edit Bike' : 'Add Bike';
        }
        
        if (bike) {
            const typeInput = document.getElementById('bikeType');
            const statusInput = document.getElementById('bikeStatus');
            const priceInput = document.getElementById('bikePrice');
            const descInput = document.getElementById('bikeDescription');
            const photoInput = document.getElementById('bikePhoto');
            
            if (typeInput) typeInput.value = bike.bike_type || '';
            if (statusInput) statusInput.value = bike.status_bike || 'Available';
            if (priceInput) priceInput.value = bike.price_per_hour || '';
            if (descInput) descInput.value = bike.description || '';
            if (photoInput) photoInput.value = bike.photo || '';
        } else {
            if (bikeForm) bikeForm.reset();
        }
        
        if (bikeModalMessage) {
            bikeModalMessage.textContent = '';
            bikeModalMessage.style.color = '';
        }
        if (bikeModal) {
            bikeModal.style.display = 'flex';
        }
    };

    const closeBikeModal = () => {
        if (!bikeModal) return;
        bikeModal.style.display = 'none';
        editingBikeId = null;
        if (bikeForm) bikeForm.reset();
        if (bikeModalMessage) {
            bikeModalMessage.textContent = '';
            bikeModalMessage.style.color = '';
        }
    };

    if (bikesTableBody) {
        bikesTableBody.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;
            const action = target.dataset.action;
            const id = target.dataset.id;

            if (action === 'edit-bike' && id) {
                fetch(DATA_API, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success || !data.bikes) {
                            alert('Failed to load bike data.');
                            return;
                        }
                        const bike = data.bikes.find(b => b.bike_id === Number(id));
                        if (bike) {
                            openBikeModal(bike);
                        }
                    })
                    .catch(() => {
                        alert('Network error while loading bike.');
                    });
            }

            if (action === 'delete-bike' && id) {
                if (!confirm('Delete this bike?')) return;
                fetch(DATA_API, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete_bike',
                        bike_id: Number(id)
                    })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.success) {
                            alert(data.message || 'Failed to delete bike.');
                            return;
                        }
                        loadAdminData();
                    })
                    .catch(() => {
                        alert('Network error while deleting bike.');
                    });
            }
        });
    }

    // Initialize bike modal on page load
    initBikeModal();

    updateViewFromSession();
});

