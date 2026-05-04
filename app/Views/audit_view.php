<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>5S GOOD HOUSEKEEPING PROGRAM SCORESHEET</title>
    <link rel="stylesheet" href="<?= base_url('css/styles.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
</head>
<body>
    
    <!-- Floating User Button - Changes based on login state -->
    <div class="floating-user-btn" id="userMenuBtn">
        <button class="floating-login-btn" id="loginBtn">
            <i class="fas fa-sign-in-alt"></i> Login / Register
        </button>
        <div class="user-dropdown" id="userDropdown" style="display: none;">
            <div class="user-info-header">
                <i class="fas fa-user-circle"></i>
                <span id="userDisplayName">User</span>
            </div>
            <div class="dropdown-divider"></div>
            <a href="#" onclick="viewProfile()"><i class="fas fa-id-card"></i> My Profile</a>
            <a href="#" onclick="changePassword()"><i class="fas fa-key"></i> Change Password</a>
            <a href="#" onclick="viewAuditHistory()"><i class="fas fa-history"></i> Audit History</a>
            <div class="dropdown-divider"></div>
            <a href="#" onclick="logout()" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Header Section -->
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-clipboard-check"></i> 5S GOOD HOUSEKEEPING PROGRAM SCORESHEET</h1>
                <p class="subtitle">Annual Audit System</p>
                <div class="header-info-table">
                    <div class="info-item">
                        <h1>Scoring System</h1> 
                        <table>
                            <tr>
                                <th>Scale/# of Findings</th>
                                <th>Score</th>
                                <th>Maturity Level</th>
                            </tr>
                            <tr>
                                <td><h4>10 or more</h4><p>(No evidence shown)</p></td>
                                <td>0</td>
                                <td class="lvl1">Level 1</td>
                            </tr>
                            <tr>
                                <td><h4>7-9</h4><p>(Only evident here and there)</p></td>
                                <td>1</td>
                                <td class="lvl2">Level 2</td>
                            </tr>
                            <tr>
                                <td><h4>4-6</h4><p>(Applied and evident in some areas)</p></td>
                                <td>2</td>
                                <td class="lvl3">Level 3</td>
                            </tr>
                            <tr>
                                <td><h4>1-3</h4>(Applied and evident in most areas)</td>
                                <td>3</td>
                                <td class="lvl4">Level 4</td>
                            </tr>
                            <tr>
                                <td><h4>Zero or None</h4><p>(Thoroughly evident and applied to all areas)</p></td>
                                <td>4</td>
                                <td class="lvl5">Level 5</td>
                            </tr>
                        </table>
                    </div>
                    <div class="info-item">
                        <h1>Equivalent Table</h1> 
                        <table>
                            <tr>
                                <th>Score</th>
                                <th>Maturity Level</th>
                            </tr>
                            <tr>
                                <td>3.21-4.00</td>
                                <td class="lvl5">Level 5</td>
                            </tr>
                            <tr>
                                <td>2.41-3.20</td>
                                <td class="lvl4">Level 4</td>
                            </tr>
                            <tr>
                                <td>1.61-2.40</td>
                                <td class="lvl3">Level 3</td>
                            </tr>
                            <tr>
                                <td>0.81-1.60</td>
                                <td class="lvl2">Level 2</td>
                            </tr>
                            <tr>
                                <td>0-0.80</td>
                                <td class="lvl1">Level 1</td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="header-info">
                    <div class="info-log">
                        <label for="currentAuditor"><i class="fas fa-user"></i> Auditor (Current Quarter):</label>
                        <input type="text" id="currentAuditor" placeholder="Enter auditor name for this quarter">
                    </div>
                    <div class="info-log">
                        <label for="currentObserverr"><i class="fas fa-user"></i> Observer (Current Quarter):</label>
                        <input type="text" id="currentObserver" placeholder="Enter observer name for this quarter">
                    </div>
                    <div class="info-log">
                        <label for="department"><i class="fas fa-building"></i> Audit Area:</label>
                        <input type="text" id="department" placeholder="Enter Audit Area">
                    </div>
                    <div class="info-log">
                        <label for="auditDate"><i class="fas fa-calendar-alt"></i> Audit Date:</label>
                        <input type="date" id="auditDate" class="date-picker">
                    </div>
                </div>
            </div>
        </div>

        <!-- Quarter Tabs -->
        <div class="quarter-tabs-container">
            <div class="quarter-tabs">
                <button class="quarter-tab active" data-quarter="1">
                    <i class="fas fa-1"></i> First Quarter
                </button>
                <button class="quarter-tab" data-quarter="2">
                    <i class="fas fa-2"></i> Second Quarter
                </button>
                <button class="quarter-tab" data-quarter="3">
                    <i class="fas fa-3"></i> Third Quarter
                </button>
                <button class="quarter-tab" data-quarter="4">
                    <i class="fas fa-4"></i> Fourth Quarter
                </button>
            </div>
            <div class="current-quarter-indicator" id="currentQuarterIndicator">
                Currently Viewing: <span>First Quarter</span>
            </div>
        </div>

        <!-- Quarter Content Container -->
        <div class="quarter-content-container">
            <div id="quarterContent"></div>
        </div>
        
        <!-- Quarter Navigation Buttons -->
        <div class="quarter-navigation">
            <button class="nav-button prev-quarter" onclick="navigateQuarter('prev')">
                <i class="fas fa-chevron-left"></i> Previous Quarter
            </button>
            <div class="current-quarter-display">
                <span class="quarter-label">Current Quarter:</span>
                <span class="quarter-name" id="navCurrentQuarter">First Quarter</span>
            </div>
            <button class="nav-button next-quarter" onclick="navigateQuarter('next')">
                Next Quarter <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <!-- Progress Summary -->
        <div class="progress-summary" id="sheetSummary">
            <div class="progress-header">
                <h3><i class="fas fa-chart-bar"></i> Sheet Summary - 5S Performance Report</h3>
                <button class="btn-refresh" onclick="updateSheetSummary()">
                    <i class="fas fa-sync-alt"></i> Refresh Summary
                </button>
            </div>
            <div class="summary-table-container">
                <table class="sheet-summary-table">
                    <thead>
                        <tr>
                            <th>5S Categories</th>
                            <th>Q1<br><span class="quarter-status" id="q1-status">Not Started</span></th>
                            <th>Q2<br><span class="quarter-status" id="q2-status">Not Started</span></th>
                            <th>Q3<br><span class="quarter-status" id="q3-status">Not Started</span></th>
                            <th>Q4<br><span class="quarter-status" id="q4-status">Not Started</span></th>
                            <th>Annual<br>Average</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="category-name"><i class="fas fa-filter"></i> Sort (Seiri)</td>
                            <td id="sort-q1">0.00</td>
                            <td id="sort-q2">0.00</td>
                            <td id="sort-q3">0.00</td>
                            <td id="sort-q4">0.00</td>
                            <td id="sort-avg" class="annual-average">0.00</td>
                        </tr>
                        <tr>
                            <td class="category-name"><i class="fas fa-th-large"></i> Systematize (Seiton)</td>
                            <td id="systematize-q1">0.00</td>
                            <td id="systematize-q2">0.00</td>
                            <td id="systematize-q3">0.00</td>
                            <td id="systematize-q4">0.00</td>
                            <td id="systematize-avg" class="annual-average">0.00</td>
                        </tr>
                        <tr>
                            <td class="category-name"><i class="fas fa-broom"></i> Sweep (Seiso)</td>
                            <td id="sweep-q1">0.00</td>
                            <td id="sweep-q2">0.00</td>
                            <td id="sweep-q3">0.00</td>
                            <td id="sweep-q4">0.00</td>
                            <td id="sweep-avg" class="annual-average">0.00</td>
                        </tr>
                        <tr>
                            <td class="category-name"><i class="fas fa-clipboard-list"></i> Standardize (Seiketsu)</td>
                            <td id="standardize-q1">0.00</td>
                            <td id="standardize-q2">0.00</td>
                            <td id="standardize-q3">0.00</td>
                            <td id="standardize-q4">0.00</td>
                            <td id="standardize-avg" class="annual-average">0.00</td>
                        </tr>
                        <tr>
                            <td class="category-name"><i class="fas fa-trophy"></i> Self-Discipline (Shitsuke)</td>
                            <td id="discipline-q1">0.00</td>
                            <td id="discipline-q2">0.00</td>
                            <td id="discipline-q3">0.00</td>
                            <td id="discipline-q4">0.00</td>
                            <td id="discipline-avg" class="annual-average">0.00</td>
                        </tr>
                        <tr class="total-row">
                            <td><strong>Total Average Score</strong></td>
                            <td id="total-q1"><strong>0.00</strong></td>
                            <td id="total-q2"><strong>0.00</strong></td>
                            <td id="total-q3"><strong>0.00</strong></td>
                            <td id="total-q4"><strong>0.00</strong></td>
                            <td id="total-avg" class="annual-average total-average"><strong>0.00</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="summary-footer">
                <div class="completion-info">
                    <span id="completion-percentage">0% Complete</span>
                    <div class="completion-bar">
                        <div class="completion-fill" id="completion-fill" style="width: 0%"></div>
                    </div>
                </div>
                <div class="annual-info">
                    Annual Performance: <span id="annual-rating">Not Rated</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn-action btn-excel" onclick="exportPhotoList()">
                <i class="fas fa-images"></i>Photo Evidences
            </button>
            <button class="btn-action btn-save" onclick="showOfficeActionPlan()">
                <i class="fas fa-print"></i> Office 5S Action Plan
            </button>
            <button class="btn-action btn-load" onclick="exportAuditResults('summary')">
                <i class="fas fa-table"></i>Summary Report
            </button>
            <button class="btn-action btn-restart" onclick="restartAudit()">
                <i class="fas fa-redo"></i> Reset
            </button>
        </div>

        <!-- Remarks and Previous Auditors Section -->
        <div class="audit-remarks-section">
            <div class="remarks-container">
                <div class="remarks-header">
                    <h3><i class="fas fa-comment-dots"></i> Audit Remarks & Sign-off</h3>
                </div>
                <div class="remarks-content">
                    <div class="remarks-field">
                        <label for="auditRemarks"><i class="fas fa-edit"></i> General Remarks / Findings:</label>
                        <textarea id="auditRemarks" rows="4" placeholder="Enter any general remarks, observations, or findings from this audit..."></textarea>
                    </div>
            
                    <div class="previous-auditors-field">
                        <label><i class="fas fa-users"></i> Previous Auditors / Reviewers:</label>
                        <div class="auditors-list" id="auditorsList">
                            <div class="auditor-entry">
                                <h3>Q1</h3>
                                <input type="text" class="auditor-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                                <input type="date" class="auditor-date" readonly style="background-color: #f5f5f5;">
                                <button class="add-auditor-btn" onclick="showAddAuditorModal(this.closest('.auditor-entry'), 'Q1')">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="observer-entry">
                                <h4>Observer</h4>
                                <input type="text" class="observer-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                            </div>

                            <div class="auditor-entry">
                                <h3>Q2</h3>
                                <input type="text" class="auditor-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                                <input type="date" class="auditor-date" readonly style="background-color: #f5f5f5;">
                                <button class="add-auditor-btn" onclick="showAddAuditorModal(this.closest('.auditor-entry'), 'Q2')">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="observer-entry">
                                <h4>Observer</h4>
                                <input type="text" class="observer-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                            </div>

                            <div class="auditor-entry">
                                <h3>Q3</h3>
                                <input type="text" class="auditor-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                                <input type="date" class="auditor-date" readonly style="background-color: #f5f5f5;">
                                <button class="add-auditor-btn" onclick="showAddAuditorModal(this.closest('.auditor-entry'), 'Q3')">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="observer-entry">
                                <h4>Observer</h4>
                                <input type="text" class="observer-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                            </div>

                            <div class="auditor-entry">
                                <h3>Q4</h3>
                                <input type="text" class="auditor-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                                <input type="date" class="auditor-date" readonly style="background-color: #f5f5f5;">
                                <button class="add-auditor-btn" onclick="showAddAuditorModal(this.closest('.auditor-entry'), 'Q4')">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="observer-entry">
                                <h4>Observer</h4>
                                <input type="text" class="observer-name" readonly placeholder="Will auto-populate" style="background-color: #f5f5f5;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="status-message" id="statusMessage"></div>
    </div>

    <!-- Add Auditor Modal -->
    <div id="addAuditorModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 12px; padding: 25px; width: 400px; max-width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0; color: #2c3e50;"><i class="fas fa-user-plus"></i> Add Additional Auditor</h3>
                <button onclick="closeAddAuditorModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #7f8c8d;">&times;</button>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #2c3e50;">Quarter:</label>
                <input type="text" id="modalQuarter" readonly style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; background: #f5f5f5;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #2c3e50;">Auditor Name:</label>
                <input type="text" id="modalAuditorName" placeholder="Enter auditor name" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button onclick="closeAddAuditorModal()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 6px; cursor: pointer;">Cancel</button>
                <button onclick="saveAdditionalAuditor()" style="padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 6px; cursor: pointer;">Add Auditor</button>
            </div>
        </div>
    </div>
    <script src="<?= base_url('js/app.js') ?>"></script>
</body>
</html>