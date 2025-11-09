
<nav class="sidebar" id="sidebar">
    <ul class="nav-links">
        <li><a href="dashboard.php" class="nav-link active">Dashboard</a></li>
        
        <?php if (hasAccess('emergency_contacts')): ?>
        <li><a href="emergency_contacts.php" class="nav-link">Emergency Contacts</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('drill_scheduling')): ?>
        <li><a href="drill_scheduling.php" class="nav-link">Drill Scheduling</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('evacuation_maps')): ?>
        <li><a href="evacuation_maps.php" class="nav-link">Evacuation Maps</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('incident_logging')): ?>
        <li><a href="incident_logging.php" class="nav-link">Incident Logging</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('safety_inspections')): ?>
        <li><a href="safety_inspections.php" class="nav-link">Safety Inspections</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('risk_assessment')): ?>
        <li><a href="risk_assessment.php" class="nav-link">Risk Assessment</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('parent_notification')): ?>
        <li><a href="parent_notification.php" class="nav-link">Parent Notification</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('compliance_reports')): ?>
        <li><a href="compliance_reports.php" class="nav-link">Compliance Reports</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('role_assignment')): ?>
        <li><a href="role_assignment.php" class="nav-link">Role Assignment</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('first_aid_monitor')): ?>
        <li><a href="first_aid_monitor.php" class="nav-link">First Aid Monitor</a></li>
        <?php endif; ?>
        
        <?php if (hasAccess('user_management')): ?>
        <li><a href="user_management.php" class="nav-link">User Management</a></li>
        <?php endif; ?>
        
    </ul>
</nav>