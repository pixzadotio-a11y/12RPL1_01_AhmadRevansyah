document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.channel[data-channel]').forEach(channel => {
        channel.addEventListener('click', function() {
            const channelId = this.getAttribute('data-channel');
            const projectId = getProjectIdFromURL();
            window.location.href = `index.php?project_id=${projectId}&channel_id=${channelId}`;
        });
    });
    const channelModal = document.getElementById('channelModal');
    const addChannelBtn = document.getElementById('addChannelBtn');
    const cancelChannelBtn = document.getElementById('cancelChannelBtn');

    if (addChannelBtn && channelModal) {
        addChannelBtn.addEventListener('click', function() {
            channelModal.style.display = 'block';
        });
    }

    if (cancelChannelBtn && channelModal) {
        cancelChannelBtn.addEventListener('click', function() {
            channelModal.style.display = 'none';
        });
    }
    const membersModal = document.getElementById('membersModal');
    const closeMembersBtn = document.getElementById('closeMembersBtn');

    if (closeMembersBtn && membersModal) {
        closeMembersBtn.addEventListener('click', function() {
            membersModal.style.display = 'none';
        });
    }
    document.querySelectorAll('.close').forEach(closeBtn => {
        closeBtn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
            }
        });
    });
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });
    const messagesContainer = document.getElementById('messagesContainer');
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
    const teamModal = document.getElementById('teamModal');
    const addTeamBtn = document.getElementById('addTeamBtn');
    const cancelTeamBtn = document.getElementById('cancelTeamBtn');
    const teamForm = document.getElementById('teamForm');

    if (addTeamBtn && teamModal) {
        addTeamBtn.addEventListener('click', function() {
            teamModal.style.display = 'block';
        });
    }

    if (cancelTeamBtn && teamModal) {
        cancelTeamBtn.addEventListener('click', function() {
            teamModal.style.display = 'none';
        });
    }

    if (teamForm) {
        teamForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const teamNameInput = document.getElementById('teamName');
            const teamName = teamNameInput ? teamNameInput.value.trim() : '';

            if (!teamName) {
                alert('Please enter a team name!');
                return;
            }

            const formData = new FormData();
            formData.append('teamName', teamName);

            fetch('../create_team.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    teamModal.style.display = 'none';
                    teamForm.reset();
                    if (data.project_id) {
                        window.location.href = 'index.php?project_id=' + data.project_id;
                    } else {
                        window.location.reload();
                    }
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error creating project. Please try again.');
            });
        });
    }
    const avatarUpload = document.getElementById('avatarUpload');
    if (avatarUpload) {
        avatarUpload.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                document.getElementById('avatarForm').submit();
            }
        });
    }
    const manageMembersModal = document.getElementById('manageMembersModal');
    const manageMembersBtn = document.getElementById('manageMembersBtn');
    const cancelManageBtn = document.getElementById('cancelManageBtn');
    const addMembersBtn = document.getElementById('addMembersBtn');

    if (manageMembersBtn && manageMembersModal) {
        manageMembersBtn.addEventListener('click', function() {
            manageMembersModal.style.display = 'block';
        });
    }

    if (cancelManageBtn && manageMembersModal) {
        cancelManageBtn.addEventListener('click', function() {
            manageMembersModal.style.display = 'none';
        });
    }

    if (addMembersBtn && manageMembersModal) {
        addMembersBtn.addEventListener('click', function() {
            const selectedUsers = Array.from(manageMembersModal.querySelectorAll('input[type="checkbox"]:checked'));
            const membersToAdd = [];
            
            selectedUsers.forEach(checkbox => {
                const userId = checkbox.value;
                const roleSelect = checkbox.closest('.member-checkbox').querySelector('.member-role-select');
                const role = roleSelect ? roleSelect.value : 'member';
                membersToAdd.push({ id: userId, role: role });
            });

            if (membersToAdd.length === 0) {
                alert('Please select at least one user to add');
                return;
            }

            const formData = new FormData();
            formData.append('project_id', getProjectIdFromURL());
            membersToAdd.forEach(member => {
                formData.append('members[]', member.id);
                formData.append('roles[]', member.role);
            });

            fetch('../add_project_members.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Members added successfully');
                    manageMembersModal.style.display = 'none';
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding members');
            });
        });
    }
    document.querySelectorAll('.remove-member').forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            if (!confirm('Are you sure you want to remove this member?')) return;

            const formData = new FormData();
            formData.append('project_id', getProjectIdFromURL());
            formData.append('user_id', userId);

            fetch('../remove_project_member.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Member removed successfully');
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error removing member');
            });
        });
    });
    const saveEditBtn = document.getElementById('saveEditBtn');
    const deleteTeamBtn = document.getElementById('deleteTeamBtn');
    const editTeamName = document.getElementById('editTeamName');

    if (saveEditBtn && editTeamName) {
        saveEditBtn.addEventListener('click', function() {
            const name = editTeamName.value.trim();
            if (!name) {
                alert('Project name is required');
                return;
            }
            
            const formData = new FormData();
            formData.append('project_id', getProjectIdFromURL());
            formData.append('name', name);
            
            fetch('../edit_project.php', { 
                method: 'POST', 
                body: formData 
            })
            .then(r => r.json())
            .then(d => {
                if (!d.success) throw new Error(d.message || 'Failed');
                alert('Project updated successfully');
                window.location.reload();
            })
            .catch(err => alert('Failed to save: ' + err.message));
        });
    }

    if (deleteTeamBtn) {
        deleteTeamBtn.addEventListener('click', function() {
            if (!confirm('Are you sure you want to delete this project? This action cannot be undone.')) return;
            const fd = new FormData();
            fd.append('project_id', getProjectIdFromURL());
            fetch('../delete_project.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (!d.success) throw new Error(d.message || 'Failed');
                alert('Project deleted');
                window.location.href = '../dashboard.php';
            })
            .catch(err => alert('Failed to delete: ' + err.message));
        });
    }
    const roleSelects = document.querySelectorAll('.role-select');
    
    roleSelects.forEach(select => {
        select.addEventListener('change', function() {
            const userId = this.getAttribute('data-user-id');
            const currentRole = this.getAttribute('data-current-role');
            const newRole = this.value;
            const projectId = getProjectIdFromURL();
            
            if (newRole === currentRole) {
                return;
            }
            
            if (!confirm(`Change role from ${currentRole} to ${newRole}?`)) {
                this.value = currentRole;
                return;
            }
            
            const memberElement = this.closest('.member') || this.closest('tr');
            const originalBackground = memberElement ? memberElement.style.backgroundColor : '';
            if (memberElement) {
                memberElement.style.backgroundColor = '#2f3136';
            }
            
            this.classList.add('updating');
            this.disabled = true;
            
            updateUserRole(userId, projectId, newRole)
                .then(data => {
                    if (data.success) {
                        this.setAttribute('data-current-role', newRole);
                        this.classList.remove('updating');
                        this.disabled = false;
                        
                        if (memberElement) {
                            memberElement.classList.add('role-update-success');
                            setTimeout(() => {
                                memberElement.classList.remove('role-update-success');
                                memberElement.style.backgroundColor = originalBackground;
                            }, 2000);
                        }
                        
                        showNotification(`Role updated to ${newRole} successfully!`, 'success');
                        
                        const currentUserId = document.querySelector('.header-user-panel') ? 
                            document.querySelector('.header-user-panel').getAttribute('data-user-id') : null;
                        if (userId == currentUserId && newRole === 'member') {
                            setTimeout(() => {
                                showNotification('You changed your own role to Member. Some features may no longer be accessible.', 'warning');
                            }, 1000);
                        }
                        
                    } else {
                        throw new Error(data.message);
                    }
                })
                .catch(error => {
                    console.error('Role update failed:', error);
                    this.value = currentRole;
                    this.classList.remove('updating');
                    this.disabled = false;
                    if (memberElement) {
                        memberElement.style.backgroundColor = originalBackground;
                    }
                    showNotification('Failed to update role: ' + error.message, 'error');
                });
        });
    });
    const calendarGrid = document.getElementById('calendarGrid');
    const monthLabel = document.getElementById('calendarMonthLabel');
    const prevBtn = document.getElementById('prevMonthBtn');
    const nextBtn = document.getElementById('nextMonthBtn');
    
    if (calendarGrid && monthLabel) {
        let current = new Date();

        function parseColor(desc) {
            if (!desc) return null;
            const match = desc.match(/COLOR:::(#[0-9a-fA-F]{6})/);
            return match ? match[1] : null;
        }
        
        function parsePinned(desc) {
            if (!desc) return false;
            return /PIN:::1/.test(desc);
        }

        const schedules = window.schedulesData || [];

        function renderCalendar(date) {
            calendarGrid.innerHTML = '';
            const year = date.getFullYear();
            const month = date.getMonth();
            const firstDay = new Date(year, month, 1);
            const startDay = firstDay.getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            monthLabel.textContent = date.toLocaleString('default', { month: 'long', year: 'numeric' });

            for (let i = 0; i < startDay; i++) {
                const empty = document.createElement('div');
                empty.className = 'calendar-day';
                calendarGrid.appendChild(empty);
            }
            
            for (let d = 1; d <= daysInMonth; d++) {
                const dayEl = document.createElement('div');
                dayEl.className = 'calendar-day';
                const num = document.createElement('div');
                num.className = 'day-num';
                num.textContent = d;
                dayEl.appendChild(num);

                const iso = new Date(year, month, d).toISOString().slice(0,10);
                const dayEvents = schedules.filter(s => s.start_date && s.start_date.slice(0,10) === iso);
                
                dayEvents.forEach(ev => {
                    const evEl = document.createElement('div');
                    evEl.className = 'calendar-event';
                    const color = parseColor(ev.description) || '#7289da';
                    const pinned = parsePinned(ev.description);
                    if (pinned) evEl.classList.add('pinned');
                    evEl.style.background = color;
                    evEl.textContent = ev.title;
                    dayEl.appendChild(evEl);
                });

                calendarGrid.appendChild(dayEl);
            }
        }

        renderCalendar(current);
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                current.setMonth(current.getMonth() - 1);
                renderCalendar(current);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                current.setMonth(current.getMonth() + 1);
                renderCalendar(current);
            });
        }
    }

    const scheduleForm = document.getElementById('scheduleForm');
    if (scheduleForm) {
        scheduleForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = new FormData(scheduleForm);
            form.append('project_id', getProjectIdFromURL());
            fetch('../create_schedule.php', {
                method: 'POST',
                body: form
            }).then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error(data.message || 'Failed');
                window.location.reload();
            })
            .catch(err => alert('Failed to create schedule: ' + err.message));
        });
    }
});

async function updateUserRole(userId, projectId, newRole) {
    const response = await fetch('../update_role.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            user_id: parseInt(userId),
            project_id: parseInt(projectId),
            new_role: newRole
        })
    });
    
    if (!response.ok) {
        throw new Error('Network response was not ok');
    }
    
    return await response.json();
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `role-notification role-notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${message}</span>
        <button class="notification-close">&times;</button>
    `;

    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#43b581' : type === 'error' ? '#f04747' : type === 'warning' ? '#faa61a' : '#7289da'};
        color: white;
        padding: 12px 16px;
        border-radius: 4px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 12px;
        max-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;

    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.style.cssText = `
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    `;

    closeBtn.addEventListener('click', () => {
        notification.remove();
    });

    document.body.appendChild(notification);

    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

const style = document.createElement('style');
style.textContent = `
@keyframes slideIn {
from {
transform: translateX(100%);
opacity: 0;
}
to {
transform: translateX(0);
opacity: 1;
}
}
    
.role-update-success {
transition: background-color 0.3s ease;
background-color: rgba(67, 181, 129, 0.1) !important;
}
`;
document.head.appendChild(style);

function initializeChannelNavigation() {
document.querySelectorAll('.channel[data-channel]').forEach(channel => {
channel.addEventListener('click', function(e) {
e.preventDefault();
const channelId = this.getAttribute('data-channel');
const projectId = getProjectIdFromURL();
            
if (channelId && projectId) {
window.location.href = `index.php?project_id=${projectId}&channel_id=${channelId}`;
}
});
});
document.querySelectorAll('.info-list .channel a').forEach(link => {
link.addEventListener('click', function(e) {
e.preventDefault();
const href = this.getAttribute('href');
if (href) {
window.location.href = href;
}
});
});
document.querySelectorAll('.server-item:not(.add-server) a').forEach(link => {
link.addEventListener('click', function(e) {
e.preventDefault();
const href = this.getAttribute('href');
if (href) {
window.location.href = href;
}
});
});
}

function updateActiveStates() {
const currentChannelId = getCurrentChannelId();
const currentView = getCurrentView();
const currentProjectId = getProjectIdFromURL();
document.querySelectorAll('.channel[data-channel]').forEach(channel => {
const channelId = channel.getAttribute('data-channel');
if (channelId === currentChannelId) {
channel.classList.add('active');
} else {
channel.classList.remove('active');
}
});
document.querySelectorAll('.info-list .channel').forEach(item => {
const link = item.querySelector('a');
if (link) {
const href = link.getAttribute('href');
if (href && href.includes(`view=${currentView}`)) {
item.classList.add('active');
} else {
item.classList.remove('active');
}
}
});
document.querySelectorAll('.server-item:not(.add-server)').forEach(server => {
const link = server.querySelector('a');
if (link) {
const href = link.getAttribute('href');
if (href && href.includes(`project_id=${currentProjectId}`)) {
server.classList.add('active');
} else {
server.classList.remove('active');
}
}
});
}

function getCurrentChannelId() {
const urlParams = new URLSearchParams(window.location.search);
return urlParams.get('channel_id');
}

function getCurrentView() {
const urlParams = new URLSearchParams(window.location.search);
return urlParams.get('view');
}

function getProjectIdFromURL() {
const urlParams = new URLSearchParams(window.location.search);
return urlParams.get('project_id');
}

document.addEventListener('DOMContentLoaded', function() {
initializeChannelNavigation();
updateActiveStates();

const messagesContainer = document.getElementById('messagesContainer');
if (messagesContainer) {
messagesContainer.scrollTop = messagesContainer.scrollHeight;
}
initializeModals();

console.log('Server navigation initialized successfully');
});

function initializeModals() {
const channelModal = document.getElementById('channelModal');
const addChannelBtn = document.getElementById('addChannelBtn');
const cancelChannelBtn = document.getElementById('cancelChannelBtn');

if (addChannelBtn && channelModal) {
addChannelBtn.addEventListener('click', function() {
channelModal.style.display = 'block';
});
}

if (cancelChannelBtn && channelModal) {
cancelChannelBtn.addEventListener('click', function() {
channelModal.style.display = 'none';
});
}

document.querySelectorAll('.close').forEach(closeBtn => {
closeBtn.addEventListener('click', function() {
const modal = this.closest('.modal');
if (modal) {
modal.style.display = 'none';
}
});
});

window.addEventListener('click', function(event) {
if (event.target.classList.contains('modal')) {
event.target.style.display = 'none';
}
});
}

function updateURLParams(params) {
const url = new URL(window.location);
Object.keys(params).forEach(key => {
if (params[key]) {
url.searchParams.set(key, params[key]);
} else {
url.searchParams.delete(key);
}
});
window.history.replaceState({}, '', url);
}

function loadChannelContent(channelId) {
const projectId = getProjectIdFromURL();
if (!projectId || !channelId) return;
const contentArea = document.querySelector('.server-main-content');
if (contentArea) {
contentArea.style.opacity = '0.7';
}
window.location.href = `index.php?project_id=${projectId}&channel_id=${channelId}`;
}

function loadView(view) {
const projectId = getProjectIdFromURL();
if (!projectId) return;
if (view) {
window.location.href = `index.php?project_id=${projectId}&view=${view}`;
} else {
window.location.href = `index.php?project_id=${projectId}`;
}
}

function debugNavigation() {
console.log('=== NAVIGATION DEBUG INFO ===');
console.log('Current Project ID:', getProjectIdFromURL());
console.log('Current Channel ID:', getCurrentChannelId());
console.log('Current View:', getCurrentView());
console.log('Channels found:', document.querySelectorAll('.channel[data-channel]').length);
console.log('Server items found:', document.querySelectorAll('.server-item').length);
console.log('=============================');
}

function initializeCreateProject() {
const createProjectBtn = document.getElementById('createProjectBtn');
const createProjectModal = document.getElementById('createProjectModal');
const cancelProjectBtn = document.getElementById('cancelProjectBtn');
const createProjectForm = document.getElementById('createProjectForm');
const closeProjectModal = createProjectModal ? createProjectModal.querySelector('.close') : null;
if (createProjectBtn && createProjectModal) {
createProjectBtn.addEventListener('click', function() {
createProjectModal.style.display = 'block';
});
}
if (cancelProjectBtn && createProjectModal) {
cancelProjectBtn.addEventListener('click', function() {
createProjectModal.style.display = 'none';
createProjectForm.reset();
});
}
if (closeProjectModal && createProjectModal) {
closeProjectModal.addEventListener('click', function() {
createProjectModal.style.display = 'none';
createProjectForm.reset();
});
}
if (createProjectForm) {
createProjectForm.addEventListener('submit', function(e) {
e.preventDefault();
            
const projectName = document.getElementById('projectName').value.trim();
const projectDescription = document.getElementById('projectDescription').value.trim();

if (!projectName) {
alert('Please enter a project name!');
return;
}

createProject(projectName, projectDescription);
});
}
}

function createProject(projectName, projectDescription) {
const formData = new FormData();
formData.append('projectName', projectName);
if (projectDescription) {
formData.append('projectDescription', projectDescription);
}
const submitBtn = document.querySelector('#createProjectForm .btn-primary');
const originalText = submitBtn.textContent;
submitBtn.textContent = 'Creating...';
submitBtn.disabled = true;

fetch('../create_team.php', {
method: 'POST',
body: formData
})
.then(response => response.json())
.then(data => {
if (data.success) {
alert('Project created successfully!');
document.getElementById('createProjectModal').style.display = 'none';
document.getElementById('createProjectForm').reset();
            
if (data.project_id) {
window.location.href = `index.php?project_id=${data.project_id}`;
}
} else {
throw new Error(data.message || 'Failed to create project');
}
})
.catch(error => {
console.error('Error:', error);
alert('Error creating project: ' + error.message);
})
.finally(() => {
submitBtn.textContent = originalText;
submitBtn.disabled = false;
});
}

document.addEventListener('DOMContentLoaded', function() {
initializeCreateProject();
});

document.addEventListener('DOMContentLoaded', function() {
debugNavigation();
});

window.addEventListener('popstate', function() {
setTimeout(debugNavigation, 100);
});