// Handles testimonial rendering and comment submission with user authentication support
document.addEventListener('DOMContentLoaded', () => {
    const ridersList = document.getElementById('ridersList');
    const commentForm = document.getElementById('ridersCommentForm');

    if (!ridersList || !commentForm) return;

    const API_URL = '../php/comments.php';

    // Simple per-browser token for guest users
    const CLIENT_TOKEN_KEY = 'bikymecto_comment_token';
    let clientToken = localStorage.getItem(CLIENT_TOKEN_KEY);
    if (!clientToken) {
        clientToken = 'client_' + Math.random().toString(36).slice(2) + Date.now().toString(36);
        localStorage.setItem(CLIENT_TOKEN_KEY, clientToken);
    }

    let comments = [];
    let currentUserId = null;

    const formatTime = (isoString) => {
        if (!isoString) return '';
        try {
            const date = new Date(isoString);
            return date.toLocaleString();
        } catch (e) {
            return '';
        }
    };

    const renderComments = () => {
        ridersList.innerHTML = '';
        if (!comments.length) {
            const empty = document.createElement('p');
            empty.textContent = 'No comments yet. Be the first to share your experience!';
            empty.className = 'riders__empty';
            ridersList.appendChild(empty);
            return;
        }

        comments.forEach((comment) => {
            const card = document.createElement('article');
            card.className = 'riders__card';
            card.dataset.id = comment.comment_id;

            // FIXED: Only use is_mine flag from server
            // The server already checks user_id correctly
            const isMine = comment.is_mine === true;

            const displayName = comment.user_fullname || comment.name;

            card.innerHTML = `
                <div class="riders__card-header">
                    <span class="riders__name">${displayName}</span>
                    <span class="riders__time">${formatTime(comment.created_at)}</span>
                </div>
                <p class="riders__message">${comment.message}</p>
                ${isMine ? `
                    <div class="riders__actions">
                        <button type="button" class="riders__btn-edit">Edit</button>
                        <button type="button" class="riders__btn-delete">Delete</button>
                    </div>
                ` : ''}
            `;

            if (isMine) {
                const editBtn = card.querySelector('.riders__btn-edit');
                const deleteBtn = card.querySelector('.riders__btn-delete');

                editBtn.addEventListener('click', () => {
                    const newMessage = prompt('Edit your comment:', comment.message);
                    if (!newMessage || !newMessage.trim()) return;

                    fetch(API_URL, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            comment_id: comment.comment_id,
                            message: newMessage.trim(),
                            client_token: clientToken
                        })
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) {
                                alert(data.message || 'Failed to update comment.');
                                return;
                            }
                            comment.message = newMessage.trim();
                            renderComments();
                        })
                        .catch(() => {
                            alert('Network error while updating comment.');
                        });
                });

                deleteBtn.addEventListener('click', () => {
                    if (!confirm('Delete this comment?')) return;

                    fetch(`${API_URL}?id=${encodeURIComponent(comment.comment_id)}&client_token=${encodeURIComponent(clientToken)}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) {
                                alert(data.message || 'Failed to delete comment.');
                                return;
                            }
                            comments = comments.filter(c => c.comment_id !== comment.comment_id);
                            renderComments();
                        })
                        .catch(() => {
                            alert('Network error while deleting comment.');
                        });
                });
            }

            ridersList.appendChild(card);
        });
    };

    const loadComments = () => {
        fetch(API_URL, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(res => res.json())
            .then(data => {
                if (!data.success || !Array.isArray(data.comments)) {
                    comments = [];
                } else {
                    comments = data.comments;
                    currentUserId = data.current_user_id || null;
                }
                renderComments();
            })
            .catch(() => {
                comments = [];
                renderComments();
            });
    };

    commentForm.addEventListener('submit', (event) => {
        event.preventDefault();

        const formData = new FormData(commentForm);
        const name = String(formData.get('name') || '').trim();
        const message = String(formData.get('message') || '').trim();

        if (!message) {
            alert('Please enter a message');
            return;
        }

        // If not logged in, name is required
        if (!currentUserId && !name) {
            alert('Please enter your name');
            return;
        }

        fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                name,
                message,
                client_token: clientToken
            })
        })
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.comment) {
                    alert(data.message || 'Failed to submit comment.');
                    return;
                }
                comments.unshift(data.comment);
                renderComments();
                commentForm.reset();
            })
            .catch(() => {
                alert('Network error while submitting comment.');
            });
    });

    loadComments();
});