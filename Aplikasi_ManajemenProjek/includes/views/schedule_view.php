<?php

?>
<div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
    <div class="info-section">
        <h3>Schedule</h3>
        <?php if ($project['role'] === 'admin'): ?>
        <form class="schedule-form" id="scheduleForm" style="display:grid; grid-template-columns:1fr 1fr auto; gap:12px; margin-bottom:20px;">
            <input type="text" name="title" placeholder="Title *" required style="grid-column:1 / -1; padding:10px; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde;">
            <input type="date" name="date" required style="padding:10px; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde;">
            <input type="color" name="color" value="#5865f2" title="Color" style="width:50px; height:40px; border:none; border-radius:6px; cursor:pointer;">
            <textarea name="description" placeholder="Description" style="grid-column:1 / -1; padding:10px; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde; min-height:80px; resize:vertical;"></textarea>
            <div class="schedule-actions" style="grid-column: 1 / -1;">
                <button type="submit" class="btn-primary">Add</button>
            </div>
        </form>
        <?php endif; ?>
        <div class="calendar-controls" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; padding:12px; background:#2f3136; border-radius:8px;">
            <div id="calendarMonthLabel" style="font-size:18px; font-weight:600; color:#dcddde;"></div>
            <div style="display:flex;gap:8px;">
                <button class="btn-secondary" id="prevMonthBtn">Prev</button>
                <button class="btn-secondary" id="nextMonthBtn">Next</button>
            </div>
        </div>
        <div class="calendar-grid" id="calendarGrid" style="display:grid; grid-template-columns:repeat(7, 1fr); gap:8px;"></div>
        <!-- Modal for pinned event details -->
        <div class="modal-overlay" id="eventModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1000; align-items:center; justify-content:center;">
            <div class="modal-box" style="background:#2f3136; border:1px solid #202225; border-radius:10px; width:420px; max-width:90%; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
                <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <div class="modal-title" id="eventModalTitle" style="font-size:16px; font-weight:700; color:#fff;">Event</div>
                    <button class="modal-close" id="eventModalClose" style="background:#40444b; border:1px solid #202225; color:#dcddde; padding:6px 10px; border-radius:4px; cursor:pointer;">Close</button>
                </div>
                <div class="modal-content" style="font-size:13px; color:#b9bbbe; line-height:1.4;">
                    <div style="margin-bottom:6px;"><strong>Date:</strong> <span id="eventModalDate">-</span></div>
                    <div><strong>Description:</strong></div>
                    <div id="eventModalDesc" style="margin-top:4px; white-space:pre-wrap;"></div>
                </div>
            </div>
        </div>
    </div>
</div>


