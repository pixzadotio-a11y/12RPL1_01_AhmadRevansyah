document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard JavaScript loaded');

    const projectModal = document.getElementById('projectModal');
    const addTeamBtn = document.getElementById('addTeamBtn');
    
    if (projectModal && addTeamBtn) {
        console.log('Initializing project modal for admin');
        
        const closeBtn = projectModal.querySelector('.close');
        const cancelProjectBtn = document.getElementById('cancelProjectBtn');
        const projectForm = document.getElementById('projectForm');

        addTeamBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Opening project modal');
            projectModal.style.display = 'block';
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                projectModal.style.display = 'none';
            });
        }

        if (cancelProjectBtn) {
            cancelProjectBtn.addEventListener('click', function() {
                projectModal.style.display = 'none';
            });
        }

        if (projectForm) {
            projectForm.addEventListener('submit', function(e) {
                e.preventDefault();
                console.log('Project form submission started');
                
                const projectName = document.getElementById('projectName').value;
                
                if (projectName.trim()) {
                    const formData = new FormData();
                    formData.append('projectName', projectName);
                    
                    console.log('Sending project creation request...');
                    
                    fetch('create_team.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        console.log('Project creation response:', data);
                        if (data.success) {
                            alert(data.message);
                            projectModal.style.display = 'none';
                            projectForm.reset();
                            window.location.href = 'server.php?project_id=' + data.project_id;
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Project creation error:', error);
                        alert('Error creating project. Please try again.');
                    });
                } else {
                    alert('Please enter a project name!');
                }
            });
        }
    }

    const profileBtn = document.getElementById('profileBtn');
    if (profileBtn) {
        profileBtn.addEventListener('click', function() {
            console.log('Navigating to profile');
            window.location.href = 'profile.php';
        });
    }

    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });

    function initTooltips() {
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        tooltipElements.forEach(el => {
            el.addEventListener('mouseenter', function() {

            });
        });
    }
    
    initTooltips();

    console.log('Server links found:', document.querySelectorAll('.server-link').length);
    
    console.log('Dashboard initialization complete');
});

window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
});
