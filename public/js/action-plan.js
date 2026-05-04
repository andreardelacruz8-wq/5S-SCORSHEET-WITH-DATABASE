document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, setting up action plan...');
    
    // Get URL parameters
    const params = new URLSearchParams(window.location.search);
    
    // Fill in header data
    const areaAuditedElem = document.getElementById('area-audited');
    if (areaAuditedElem) {
        areaAuditedElem.textContent = params.get('site') || '__________________';
    }
    
    const date = params.get('date') || new Date().toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    const auditDateElem = document.getElementById('audit-date');
    if (auditDateElem) {
        auditDateElem.textContent = date;
    }
    
    const footerDateElem = document.getElementById('footer-date');
    if (footerDateElem) {
        footerDateElem.textContent = date;
    }
    
    // SETUP QUARTER TABLES
    setupQuarterTables();
    
    // LOAD SAVED DATA FROM LOCALSTORAGE - ONLY FOR PREVIOUS AUDIT TABLE
    loadPreviousAuditData();
    
    // Load audit state and populate quarter tables
    loadAuditStateAndPopulate();
    
    // Load quarter dates from main form
    loadQuarterDatesFromMainForm();
    
    // Load saved editable data for quarter tables
    loadQuarterTablesEditableData();
    loadActionPlanFromDatabase();
    
    // Setup auto-close for target date fields
    setupAutoCloseOnTargetDate();
    
    // Count open items
    updateOpenItemsCount();
    updateCategoryCounts();
    
    // Setup event listeners
    setupEventListeners();
    
    // Add auto-save to editable columns only
    document.querySelectorAll('input, select, textarea').forEach(function(input) {
        input.addEventListener('change', function() {
            const container = this.closest('.table-container');
            const title = container?.querySelector('p')?.textContent || '';
            
            if (title === 'Previous Audit') {
                savePreviousAuditData();
                updateOpenItemsCount();
                updateCategoryCounts();
            } else if (title.includes('Quarter')) {
                const cell = this.closest('td');
                if (cell) {
                    const tdIndex = Array.from(cell.parentNode.children).indexOf(cell);
                    if (tdIndex === 4 || tdIndex === 5 || tdIndex === 6) {
                        saveQuarterTablesEditableData();
                        updateOpenItemsCount();
                    }
                }
            }
        });
    });
    
    console.log('Action Plan setup complete');
});

// ==================== AUTO-CLOSE FUNCTION ====================

function setupAutoCloseOnTargetDate() {
    const tables = document.querySelectorAll('.table-container');
    
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || '';
        
        if (title.includes('Quarter') || title === 'Previous Audit') {
            const rows = container.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const targetDateInput = row.querySelector('td:nth-child(5) input[type="date"]');
                const statusSelect = row.querySelector('td:nth-child(6) select');
                
                if (targetDateInput && statusSelect) {
                    // Remove any existing listener to avoid duplicates
                    targetDateInput.removeEventListener('change', autoCloseHandler);
                    // Add new listener
                    targetDateInput.addEventListener('change', function() {
                        autoCloseHandler(this, statusSelect);
                    });
                }
            });
        }
    });
}

function autoCloseHandler(targetDateInput, statusSelect) {
    if (targetDateInput && targetDateInput.value) {
        // If a target date is entered, set status to 'close' (C)
        const oldValue = statusSelect.value;
        statusSelect.value = 'close';
        
        // Also update the display text if it's a select with O/C options
        if (statusSelect.options.length > 0) {
            for (let i = 0; i < statusSelect.options.length; i++) {
                if (statusSelect.options[i].value === 'close') {
                    statusSelect.selectedIndex = i;
                    break;
                }
            }
        }
        
        console.log(`Auto-closed: Target date set to ${targetDateInput.value}, status changed from "${oldValue}" to "close"`);
        
        // Save the change
        saveQuarterTablesEditableData();
        updateOpenItemsCount();
        
        // Show visual feedback
        const row = targetDateInput.closest('tr');
        if (row) {
            row.style.backgroundColor = '#e8f8e8';
            setTimeout(() => {
                row.style.backgroundColor = '';
            }, 500);
        }
    }
}

// Function to manually set status based on target date (for existing rows on load)
function checkAndSetStatusFromTargetDate(row) {
    const targetDateInput = row.querySelector('td:nth-child(5) input[type="date"]');
    const statusSelect = row.querySelector('td:nth-child(6) select');
    
    if (targetDateInput && targetDateInput.value && statusSelect) {
        // If target date has a value but status is not 'close', auto-close it
        if (statusSelect.value !== 'close') {
            statusSelect.value = 'close';
            console.log('Auto-closed existing row on load');
        }
    }
}

// ==================== HELPER FUNCTIONS ====================

function isInPreviousAuditTable(element) {
    const container = element.closest('.table-container');
    if (container) {
        const title = container.querySelector('p')?.textContent || '';
        return title === 'Previous Audit';
    }
    return false;
}

// ==================== QUESTIONS DATA ====================
const questionTextMap = {
    'q1.1': 'Aisles, stairways, corners etc. are free from obstruction.',
    'q1.2': 'All tripping hazards such as electrical wires, equipment cables, etc. are removed.',
    'q1.3': 'Wires or cables are neatly bundled and organized.',
    'q1.4': 'Items/supplies have been sorted, separating needed from unneeded.',
    'q1.5': 'Critical items are protected from damages such as floods, water leakages, etc.',
    'q1.6': 'Only the required paperworks/equipment/items are present in the work area.',
    'q1.7': 'Unneeded items/equipment have been removed from the work area.',
    'q1.8': 'Items on top do not occupy more than 50% of the working space.',
    'q1.9': 'No unnecessary items and only a maximum of 3 personal effects are found on top.',
    'q1.10': 'Items/supplies have been sorted, separating needed from unneeded.',
    'q1.11': 'Unneeded/unnecessary items have been marked with color-coded tags.',
    'q1.12': 'Color-coding system is properly implemented and understood by all staff.',
    'q2.1': 'Aisleways, workstations, and equipment location are identified.',
    'q2.2': 'Hazardous items are kept away from items preventing contamination.',
    'q2.3': 'Labels indicate the contents or drawers, shelves, cabinets, file boxes, etc.',
    'q2.4': 'Shared drawers, cabinets, work surfaces, and storage areas are clearly labeled.',
    'q2.5': 'Items are clearly labeled and placed in their proper locations.',
    'q2.6': 'Use of standard desktop wallpaper.',
    'q2.7': 'Screen icons/files are neatly organized.',
    'q2.8': 'Level Stock Indicator or Checklist/Inventory or Supplies are available and updated.',
    'q2.9': 'Supplies, unneeded items and outdated documents are labeled and properly stored.',
    'q2.10': 'Safety equipment are properly labeled and in good condition.',
    'q2.11': 'Fire hoses, fire extinguishers, and other emergency equipment are prominently displayed.',
    'q2.12': 'Electrical systems such as switches, circuit breakers, etc. are clearly labeled.',
    'q2.13': 'Waste bins are properly labeled, covered and placed in their proper locations.',
    'q3.1': 'Equipment, computers, work surfaces, and storage areas are cleaned and maintained.',
    'q3.2': 'Common areas are cleaned and maintained.',
    'q3.3': 'Work stations are neat, cleaned, and organized.',
    'q3.4': 'Cleaning schedule is in place and implemented.',
    'q3.5': 'Cleaning checklist for restroom is available and updated.',
    'q3.6': 'Waste are collected and disposed of correctly.',
    'q3.7': 'Walls, ceilings, floors and other structures are cleaned and in good condition.',
    'q3.8': 'Furnitures and fixtures are cleaned and in good condition.',
    'q3.9': 'Equipment, lightings, outlets, fire extinguishers were inspected and are in good condition.',
    'q3.10': 'Items for repair or damaged were reported to the assigned Safety Officer.',
    'q4.1': 'The work environment is well-lighted and well-ventilated.',
    'q4.2': 'All signages, labels, warnings etc. are cleaned and easy to read.',
    'q4.3': 'Appropriate visual displays and controls are posted.',
    'q4.4': 'The 5S Quality Work Standards and results are clearly displayed.',
    'q4.5': 'Specific cleaning and organizing tasks have been developed and assigned.',
    'q4.6': 'All staff are trained and fully understand the 5S procedures.',
    'q4.7': 'Maintenance records are updated regularly.',
    'q5.1': 'Proper sorting of necessary and unnecessary items are in place (S1).',
    'q5.2': 'Standardized use of labels, signs & colors to identify conditions (S2).',
    'q5.3': 'Standardized cleaning, sanitizing, and work procedures are followed (S3).',
    'q5.4': 'People, Environment and Visual Management are in place (S4).',
    'q5.5': 'The CSC and DOST prescribed dress code and wearing of office ID are followed.',
    'q5.6': 'All staff are involved in the improvement activities.',
    'q5.7': 'S5 Open Action Items for S1 Category are acted upon.',
    'q5.8': 'S5 Open Action Items for S2 Category are acted upon.',
    'q5.9': 'S5 Open Action Items for S3 Category are acted upon.',
    'q5.10': 'S5 Open Action Items for S4 Category are acted upon.',
    'q5.11': '5S and Office documentation and instructions are current.',
    'q5.12': 'Time and resources are allocated to 5S activities.'
};

// ==================== SETUP QUARTER TABLES ====================

function setupQuarterTables() {
    const tables = document.querySelectorAll('.table-container');
    
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || '';
        
        if (title.includes('Quarter') && title !== 'Previous Audit') {
            const rows = container.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                
                // Make columns 0-3 read-only
                const dateInput = cells[0]?.querySelector('input');
                if (dateInput) {
                    dateInput.readOnly = true;
                    dateInput.style.backgroundColor = '#f0f0f0';
                    dateInput.style.cursor = 'not-allowed';
                }
                
                const refSelect = cells[1]?.querySelector('select');
                if (refSelect) {
                    refSelect.disabled = true;
                    refSelect.style.backgroundColor = '#f0f0f0';
                    refSelect.style.cursor = 'not-allowed';
                }
                
                const descriptionField = cells[2]?.querySelector('textarea');
                if (descriptionField) {
                    descriptionField.readOnly = true;
                    descriptionField.style.backgroundColor = '#f0f0f0';
                    descriptionField.style.cursor = 'not-allowed';
                }
                
                const findingsInput = cells[3]?.querySelector('input');
                if (findingsInput) {
                    findingsInput.readOnly = true;
                    findingsInput.style.backgroundColor = '#f0f0f0';
                    findingsInput.style.cursor = 'not-allowed';
                }
                
                // Make columns 4-6 editable
                const targetDateInput = cells[4]?.querySelector('input');
                if (targetDateInput) {
                    targetDateInput.readOnly = false;
                    targetDateInput.style.backgroundColor = 'white';
                    targetDateInput.style.cursor = 'text';
                }
                
                const statusSelect = cells[5]?.querySelector('select');
                if (statusSelect) {
                    statusSelect.disabled = false;
                    statusSelect.style.backgroundColor = 'white';
                    statusSelect.style.cursor = 'pointer';
                }
                
                const forActionSelect = cells[6]?.querySelector('select');
                if (forActionSelect) {
                    forActionSelect.disabled = false;
                    forActionSelect.style.backgroundColor = 'white';
                    forActionSelect.style.cursor = 'pointer';
                }
            });
            
            // Add info label if not already present
            if (!container.querySelector('.info-label')) {
                const infoLabel = document.createElement('div');
                infoLabel.className = 'info-label';
                infoLabel.innerHTML = '📋 <strong>Auto-populated from audit findings:</strong> Date of Audit, Ref. Criteria, Description, No. of Findings &nbsp;&nbsp;|&nbsp;&nbsp; ✏️ <strong>Editable:</strong> Target Date, Status, For Action &nbsp;&nbsp;|&nbsp;&nbsp; 🔒 <strong>Auto-close:</strong> Entering a Target Date automatically sets Status to "C"';
                infoLabel.style.fontSize = '11px';
                infoLabel.style.color = '#555';
                infoLabel.style.marginTop = '8px';
                infoLabel.style.marginBottom = '5px';
                infoLabel.style.padding = '8px';
                infoLabel.style.backgroundColor = '#e8f4fd';
                infoLabel.style.borderRadius = '5px';
                infoLabel.style.borderLeft = '3px solid #3498db';
                const tableElem = container.querySelector('table');
                if (tableElem) {
                    container.insertBefore(infoLabel, tableElem);
                }
            }
        }
    });
}

// ==================== LOAD AUDIT STATE AND POPULATE ====================

function loadAuditStateAndPopulate() {
    try {
        const savedAuditState = localStorage.getItem('5S_auditState');
        if (savedAuditState) {
            window.auditState = JSON.parse(savedAuditState);
            console.log('Audit state loaded');
            populateAllQuarterTables();
        } else {
            window.auditState = null;
            console.log('No audit state found');
        }
    } catch (error) {
        console.error('Error loading audit state:', error);
        window.auditState = null;
    }
}

function populateAllQuarterTables() {
    if (!window.auditState) return;
    
    const tables = document.querySelectorAll('.table-container');
    
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || '';
        let quarterNumber = null;
        
        if (title === 'First Quarter') quarterNumber = 1;
        else if (title === 'Second Quarter') quarterNumber = 2;
        else if (title === 'Third Quarter') quarterNumber = 3;
        else if (title === 'Fourth Quarter') quarterNumber = 4;
        else return;
        
        const quarterData = window.auditState.quarters[quarterNumber];
        if (!quarterData) return;
        
        const findings = quarterData.findings || {};
        const comments = quarterData.comments || {};
        
        // Get all existing rows
        let rows = container.querySelectorAll('tbody tr');
        
        // Track which question IDs we've already populated
        const populatedQuestionIds = new Set();
        
        // FIRST: Populate existing rows that have Ref. Criteria selected
        rows.forEach(row => {
            const refSelect = row.querySelector('td:nth-child(2) select');
            if (refSelect && refSelect.value) {
                const questionId = refSelect.value;
                populatedQuestionIds.add(questionId);
                
                // Populate description
                const descriptionTextarea = row.querySelector('td:nth-child(3) textarea');
                if (descriptionTextarea) {
                    let commentText = comments[questionId] || questionTextMap[questionId] || '';
                    descriptionTextarea.value = commentText;
                    descriptionTextarea.style.height = 'auto';
                    descriptionTextarea.style.height = descriptionTextarea.scrollHeight + 'px';
                }
                
                // Populate findings count
                const findingsInput = row.querySelector('td:nth-child(4) input');
                if (findingsInput && findings[questionId]) {
                    findingsInput.value = findings[questionId];
                }
            }
        });
        
        // SECOND: Find ALL findings that need rows (findings > 0)
        const allFindingsToAdd = [];
        for (const [questionId, findingsValue] of Object.entries(findings)) {
            const numFindings = parseInt(findingsValue);
            if (numFindings > 0 && !populatedQuestionIds.has(questionId)) {
                allFindingsToAdd.push({ questionId, findingsValue });
            }
        }
        
        // Sort by question ID for consistent order
        allFindingsToAdd.sort((a, b) => a.questionId.localeCompare(b.questionId));
        
        // THIRD: Remove empty template rows (where Ref. Criteria is empty)
        const rowsToRemove = [];
        rows.forEach(row => {
            const refSelect = row.querySelector('td:nth-child(2) select');
            if (refSelect && !refSelect.value) {
                const findingsInput = row.querySelector('td:nth-child(4) input');
                const descriptionField = row.querySelector('td:nth-child(3) textarea');
                if ((!findingsInput || !findingsInput.value) && (!descriptionField || !descriptionField.value)) {
                    rowsToRemove.push(row);
                }
            }
        });
        
        rowsToRemove.forEach(row => row.remove());
        
        // FOURTH: Add new rows for findings
        allFindingsToAdd.forEach(({ questionId, findingsValue }) => {
            addActionRowToTable(container, quarterNumber, questionId, findingsValue, comments[questionId]);
        });
        
        // Update the rows reference after modifications
        rows = container.querySelectorAll('tbody tr');
        
        // Setup auto-close for all rows
        setupAutoCloseOnTargetDate();
        
        console.log(`Processed ${title}: ${populatedQuestionIds.size} existing, ${allFindingsToAdd.length} new, ${rowsToRemove.length} removed`);
    });
}

function addActionRowToTable(container, quarter, questionId, findingsValue, commentText) {
    const table = container.querySelector('table');
    if (!table) return;
    
    let tbody = table.querySelector('tbody');
    if (!tbody) {
        tbody = document.createElement('tbody');
        table.appendChild(tbody);
    }
    
    // Get description text
    const descriptionText = commentText || questionTextMap[questionId] || '';
    
    // Get quarter date
    let quarterDate = '';
    try {
        const savedRemarks = localStorage.getItem('auditRemarksData');
        if (savedRemarks) {
            const remarksData = JSON.parse(savedRemarks);
            const quarterAuditors = remarksData.quarterAuditors || {};
            const dateKey = `Q${quarter}Date`;
            quarterDate = quarterAuditors[dateKey] || '';
        }
    } catch (error) {
        console.error('Error getting quarter date:', error);
    }
    
    // Format date for display (YYYY-MM-DD for input)
    let formattedDate = quarterDate;
    if (quarterDate && quarterDate.includes('/')) {
        const parts = quarterDate.split('/');
        formattedDate = `${parts[2]}-${parts[1]}-${parts[0]}`;
    }
    
    const newRow = tbody.insertRow();
    const cells = [];
    for (let i = 0; i < 7; i++) {
        cells.push(newRow.insertCell());
    }
    
    // 1. Date of Audit - read-only
    const dateInput = document.createElement('input');
    dateInput.type = 'date';
    dateInput.className = 'input-field';
    dateInput.value = formattedDate;
    dateInput.readOnly = true;
    dateInput.style.backgroundColor = '#f0f0f0';
    cells[0].appendChild(dateInput);
    
    // 2. Ref. Criteria - read-only
    const refSelect = document.createElement('select');
    refSelect.className = 'input-field';
    refSelect.innerHTML = getRefCriteriaOptions();
    refSelect.value = questionId;
    refSelect.disabled = true;
    refSelect.style.backgroundColor = '#f0f0f0';
    cells[1].appendChild(refSelect);
    
    // 3. Description - read-only
    const textarea = document.createElement('textarea');
    textarea.className = 'input-field';
    textarea.value = descriptionText;
    textarea.readOnly = true;
    textarea.style.backgroundColor = '#f0f0f0';
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
    cells[2].appendChild(textarea);
    
    // 4. No. of Findings - read-only
    const findingsInput = document.createElement('input');
    findingsInput.type = 'number';
    findingsInput.min = '0';
    findingsInput.className = 'input-field';
    findingsInput.value = findingsValue;
    findingsInput.readOnly = true;
    findingsInput.style.backgroundColor = '#f0f0f0';
    cells[3].appendChild(findingsInput);
    
    // 5. Target Date - EDITABLE with auto-close
    const targetDateInput = document.createElement('input');
    targetDateInput.type = 'date';
    targetDateInput.className = 'input-field';
    targetDateInput.style.backgroundColor = 'white';
    cells[4].appendChild(targetDateInput);
    
    // 6. Status - EDITABLE (default to Open)
    const statusSelect = document.createElement('select');
    statusSelect.className = 'input-field';
    statusSelect.innerHTML = '<option value=""></option><option value="open" selected>O</option><option value="close">C</option>';
    statusSelect.style.backgroundColor = 'white';
    cells[5].appendChild(statusSelect);
    
    // Add auto-close event listener to target date
    targetDateInput.addEventListener('change', function() {
        autoCloseHandler(this, statusSelect);
        saveQuarterTablesEditableData();
        updateOpenItemsCount();
    });
    
    // Save when status changes
    statusSelect.addEventListener('change', () => {
        saveQuarterTablesEditableData();
        updateOpenItemsCount();
    });
    
    // 7. For Action - EDITABLE
    const forActionSelect = document.createElement('select');
    forActionSelect.className = 'input-field';
    forActionSelect.innerHTML = '<option value=""></option><option value="ma">Maintenance Unit</option><option value="au">Auditee</option>';
    forActionSelect.style.backgroundColor = 'white';
    forActionSelect.addEventListener('change', () => saveQuarterTablesEditableData());
    cells[6].appendChild(forActionSelect);
    
    console.log(`Added row for ${questionId} with ${findingsValue} findings`);
}

// ==================== QUARTER DATES ====================

function loadQuarterDatesFromMainForm() {
    try {
        const savedRemarks = localStorage.getItem('auditRemarksData');
        if (!savedRemarks) return;
        
        const remarksData = JSON.parse(savedRemarks);
        const quarterAuditors = remarksData.quarterAuditors || {};
        
        const quarterDates = {
            'First Quarter': quarterAuditors.Q1Date || '',
            'Second Quarter': quarterAuditors.Q2Date || '',
            'Third Quarter': quarterAuditors.Q3Date || '',
            'Fourth Quarter': quarterAuditors.Q4Date || ''
        };
        
        const tables = document.querySelectorAll('.table-container');
        
        tables.forEach(container => {
            const titleElem = container.querySelector('p');
            if (!titleElem) return;
            
            const title = titleElem.textContent.trim();
            const dateValue = quarterDates[title];
            
            if (dateValue && title !== 'Previous Audit') {
                const dateInputs = container.querySelectorAll('tbody tr td:first-child input[type="date"]');
                dateInputs.forEach(input => {
                    let formattedDate = dateValue;
                    if (dateValue && dateValue.includes('/')) {
                        const parts = dateValue.split('/');
                        formattedDate = `${parts[2]}-${parts[1]}-${parts[0]}`;
                    }
                    input.value = formattedDate;
                });
            }
        });
    } catch (error) {
        console.error('Error loading quarter dates:', error);
    }
}

// ==================== EDITABLE DATA SAVE/LOAD ====================

function saveQuarterTablesEditableData() {
    const quarterEditableData = {};
    const tables = document.querySelectorAll('.table-container');
    
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || '';
        
        if (title.includes('Quarter') && title !== 'Previous Audit') {
            quarterEditableData[title] = [];
            const rows = container.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const rowData = {};
                
                const targetDateInput = row.querySelector('td:nth-child(5) input[type="date"]');
                if (targetDateInput) rowData.targetDate = targetDateInput.value;
                
                const statusSelect = row.querySelector('td:nth-child(6) select');
                if (statusSelect) rowData.status = statusSelect.value;
                
                const forActionSelect = row.querySelector('td:nth-child(7) select');
                if (forActionSelect) rowData.forAction = forActionSelect.value;
                
                quarterEditableData[title].push(rowData);
            });
        }
    });
    
    localStorage.setItem('quarterTablesEditableData', JSON.stringify(quarterEditableData));
    syncActionPlanToDatabase();
}

function loadQuarterTablesEditableData() {
    const savedData = localStorage.getItem('quarterTablesEditableData');
    if (!savedData) return;
    
    try {
        const quarterEditableData = JSON.parse(savedData);
        const tables = document.querySelectorAll('.table-container');
        
        tables.forEach(container => {
            const title = container.querySelector('p')?.textContent || '';
            
            if (title.includes('Quarter') && quarterEditableData[title]) {
                const rows = container.querySelectorAll('tbody tr');
                const savedRows = quarterEditableData[title];
                
                rows.forEach((row, rowIndex) => {
                    if (savedRows[rowIndex]) {
                        const rowData = savedRows[rowIndex];
                        
                        const targetDateInput = row.querySelector('td:nth-child(5) input[type="date"]');
                        if (targetDateInput && rowData.targetDate) {
                            targetDateInput.value = rowData.targetDate;
                            // Auto-close if target date exists
                            const statusSelect = row.querySelector('td:nth-child(6) select');
                            if (statusSelect && rowData.targetDate && statusSelect.value !== 'close') {
                                statusSelect.value = 'close';
                            }
                        }
                        
                        const statusSelect = row.querySelector('td:nth-child(6) select');
                        if (statusSelect && rowData.status !== undefined) statusSelect.value = rowData.status;
                        
                        const forActionSelect = row.querySelector('td:nth-child(7) select');
                        if (forActionSelect && rowData.forAction !== undefined) forActionSelect.value = rowData.forAction;
                    }
                });
            }
        });
    } catch (error) {
        console.error('Error loading quarter editable data:', error);
    }
}

// ==================== PREVIOUS AUDIT TABLE ====================

function savePreviousAuditData() {
    const previousAuditContainer = getPreviousAuditContainer();
    if (!previousAuditContainer) return;
    
    const auditPlanData = {
        areaAudited: document.getElementById('area-audited')?.textContent || '',
        auditDate: document.getElementById('audit-date')?.textContent || '',
        previousAuditRows: []
    };
    
    const rows = previousAuditContainer.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const rowData = [];
        row.querySelectorAll('td').forEach(cell => {
            const input = cell.querySelector('input, textarea, select');
            if (input) {
                if (input.tagName === 'SELECT') {
                    rowData.push({ type: 'select', value: input.value });
                } else if (input.type === 'date') {
                    rowData.push({ type: 'date', value: input.value });
                } else if (input.tagName === 'TEXTAREA') {
                    rowData.push({ type: 'textarea', value: input.value });
                } else {
                    rowData.push({ type: 'input', value: input.value });
                }
            } else {
                rowData.push({ type: 'text', value: cell.textContent.trim() });
            }
        });
        auditPlanData.previousAuditRows.push(rowData);
    });
    
    localStorage.setItem('previousAuditData', JSON.stringify(auditPlanData));
    syncActionPlanToDatabase();
}

function loadPreviousAuditData() {
    const savedData = localStorage.getItem('previousAuditData');
    if (!savedData) return;
    
    try {
        const auditPlanData = JSON.parse(savedData);
        const previousAuditContainer = getPreviousAuditContainer();
        if (!previousAuditContainer) return;
        
        const rows = previousAuditContainer.querySelectorAll('tbody tr');
        
        rows.forEach((row, rowIndex) => {
            if (auditPlanData.previousAuditRows && auditPlanData.previousAuditRows[rowIndex]) {
                const rowData = auditPlanData.previousAuditRows[rowIndex];
                const cells = row.querySelectorAll('td');
                
                cells.forEach((cell, cellIndex) => {
                    if (rowData[cellIndex]) {
                        const input = cell.querySelector('input, textarea, select');
                        if (input) {
                            input.value = rowData[cellIndex].value;
                        }
                    }
                });
            }
        });
        
        // Setup auto-close for Previous Audit table
        setupAutoCloseOnTargetDate();
    } catch (error) {
        console.error('Error loading Previous Audit data:', error);
    }
}

function getPreviousAuditContainer() {
    const containers = document.querySelectorAll('.table-container');
    for (let container of containers) {
        const title = container.querySelector('p')?.textContent || '';
        if (title === 'Previous Audit') {
            return container;
        }
    }
    return null;
}

function addNewRowToPreviousAuditTable() {
    const container = getPreviousAuditContainer();
    if (!container) {
        alert('Error: Previous Audit table not found');
        return;
    }
    
    const table = container.querySelector('table');
    if (!table) return;
    
    let tbody = table.querySelector('tbody');
    if (!tbody) {
        tbody = document.createElement('tbody');
        table.appendChild(tbody);
    }
    
    const newRow = tbody.insertRow();
    const cells = [];
    for (let i = 0; i < 7; i++) {
        cells.push(newRow.insertCell());
    }
    
    // Date of Audit
    const dateInput = document.createElement('input');
    dateInput.type = 'date';
    dateInput.className = 'input-field';
    dateInput.addEventListener('change', () => savePreviousAuditData());
    cells[0].appendChild(dateInput);
    
    // Ref. Criteria
    const refSelect = document.createElement('select');
    refSelect.className = 'input-field';
    refSelect.innerHTML = getRefCriteriaOptions();
    refSelect.addEventListener('change', () => {
        updateCategoryCounts();
        savePreviousAuditData();
    });
    cells[1].appendChild(refSelect);
    
    // Description
    const textarea = document.createElement('textarea');
    textarea.className = 'input-field';
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = this.scrollHeight + 'px';
        savePreviousAuditData();
    });
    cells[2].appendChild(textarea);
    
    // No. of Findings
    const findingsInput = document.createElement('input');
    findingsInput.type = 'number';
    findingsInput.min = '0';
    findingsInput.className = 'input-field';
    findingsInput.addEventListener('input', () => savePreviousAuditData());
    cells[3].appendChild(findingsInput);
    
    // Target Date with auto-close
    const targetDateInput = document.createElement('input');
    targetDateInput.type = 'date';
    targetDateInput.className = 'input-field';
    cells[4].appendChild(targetDateInput);
    
    // Status
    const statusSelect = document.createElement('select');
    statusSelect.className = 'input-field';
    statusSelect.innerHTML = '<option value=""></option><option value="open">O</option><option value="close">C</option>';
    cells[5].appendChild(statusSelect);
    
    // Auto-close for target date
    targetDateInput.addEventListener('change', function() {
        if (this.value && statusSelect) {
            statusSelect.value = 'close';
            updateOpenItemsCount();
            savePreviousAuditData();
        }
    });
    
    statusSelect.addEventListener('change', () => {
        updateOpenItemsCount();
        savePreviousAuditData();
    });
    
    // For Action
    const forActionSelect = document.createElement('select');
    forActionSelect.className = 'input-field';
    forActionSelect.innerHTML = '<option value=""></option><option value="ma">Maintenance Unit</option><option value="au">Auditee</option>';
    forActionSelect.addEventListener('change', () => savePreviousAuditData());
    cells[6].appendChild(forActionSelect);
    
    updateOpenItemsCount();
    updateCategoryCounts();
    savePreviousAuditData();
    
    // Setup auto-close again
    setupAutoCloseOnTargetDate();
}

// ==================== COUNTER FUNCTIONS ====================

function countOpenItems() {
    let openCount = 0;
    const tables = document.querySelectorAll('.table-container table');
    
    tables.forEach(table => {
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const statusSelect = row.querySelector('td:nth-child(6) select');
            if (statusSelect && statusSelect.value === 'open') openCount++;
        });
    });
    return openCount;
}

function countItemsByCategory() {
    const counts = { 'Sort': 0, 'Systematize': 0, 'Sweep': 0, 'Standardize': 0, 'Self-Discipline': 0 };
    const tables = document.querySelectorAll('.table-container table');
    
    tables.forEach(table => {
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const refSelect = row.querySelector('td:nth-child(2) select');
            const findingsInput = row.querySelector('td:nth-child(4) input');
            
            if (refSelect && refSelect.value && findingsInput && findingsInput.value) {
                const refValue = refSelect.value;
                const findingsValue = parseInt(findingsInput.value) || 0;
                
                if (refValue.startsWith('q1.')) counts['Sort'] += findingsValue;
                else if (refValue.startsWith('q2.')) counts['Systematize'] += findingsValue;
                else if (refValue.startsWith('q3.')) counts['Sweep'] += findingsValue;
                else if (refValue.startsWith('q4.')) counts['Standardize'] += findingsValue;
                else if (refValue.startsWith('q5.')) counts['Self-Discipline'] += findingsValue;
            }
        });
    });
    return counts;
}

function updateCategoryCounts() {
    const counts = countItemsByCategory();
    const sortSpan = document.getElementById('sort-count');
    const systSpan = document.getElementById('systematize-count');
    const sweepSpan = document.getElementById('sweep-count');
    const standSpan = document.getElementById('standardize-count');
    const discSpan = document.getElementById('discipline-count');
    
    if (sortSpan) sortSpan.textContent = counts['Sort'];
    if (systSpan) systSpan.textContent = counts['Systematize'];
    if (sweepSpan) sweepSpan.textContent = counts['Sweep'];
    if (standSpan) standSpan.textContent = counts['Standardize'];
    if (discSpan) discSpan.textContent = counts['Self-Discipline'];
    return counts;
}

function updateOpenItemsCount() {
    const openCount = countOpenItems();
    const openActionsSpan = document.getElementById('open-actions');
    if (openActionsSpan) {
        openActionsSpan.innerHTML = '';
        const bold = document.createElement('b');
        bold.textContent = openCount;
        openActionsSpan.appendChild(bold);
    }
    updateCategoryCounts();
    return openCount;
}

// ==================== HELPER FUNCTIONS ====================

function getRefCriteriaOptions() {
    let options = '<option value=""></option>';
    const categories = [
        { prefix: 'q1', name: 'Sort' },
        { prefix: 'q2', name: 'Systematize' },
        { prefix: 'q3', name: 'Sweep' },
        { prefix: 'q4', name: 'Standardize' },
        { prefix: 'q5', name: 'Self-discipline' }
    ];
    
    for (const cat of categories) {
        const counts = { q1: 12, q2: 13, q3: 10, q4: 7, q5: 12 };
        const count = counts[cat.prefix];
        for (let i = 1; i <= count; i++) {
            options += `<option value="${cat.prefix}.${i}">${cat.name} ${i}</option>`;
        }
    }
    return options;
}

function setupEventListeners() {
    const closeBtn = document.getElementById('close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to close this window?')) {
                window.close();
            }
        });
    }
    
    const addButtons = document.querySelectorAll('.add-row-btn');
    addButtons.forEach(function(button) {
        const container = button.closest('.table-container');
        const title = container?.querySelector('p')?.textContent || '';
        if (title === 'Previous Audit') {
            button.addEventListener('click', function() {
                addNewRowToPreviousAuditTable();
                savePreviousAuditData();
            });
        } else {
            button.style.display = 'none';
        }
    });
}

function saveActionPlanAsExcel() {
    const openCount = countOpenItems();
    const categoryCounts = countItemsByCategory();
    const areaAudited = document.getElementById('area-audited')?.textContent || 'ActionPlan';
    const auditDate = document.getElementById('audit-date')?.textContent || '';
    
    let html = `<!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"><title>Office 5S Action Plan</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #1E3A5F; font-size: 24px; text-align: center; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; border: 1px solid #4472C4; }
        th { background-color: #4472C4; color: white; padding: 8px; border: 1px solid #2F5597; }
        td { border: 1px solid #ddd; padding: 6px; }
        .table-title { font-weight: bold; margin: 15px 0 5px; }
        .signature-section { margin-top: 100px; text-align: center; }
        .signature-line { font-family: 'Courier New', monospace; font-size: 20px; margin: 10px 0; }
    </style>
    </head>
    <body>
        <h1>OFFICE 5S ACTION PLAN</h1>
        <p><strong>Area Audited:</strong> ${areaAudited}</p>
        <p><strong>Date:</strong> ${auditDate}</p>
        <p>There are <strong>${openCount}</strong> open action items.</p>
        <p>There are <strong>${categoryCounts.Sort}</strong> Sort, <strong>${categoryCounts.Systematize}</strong> Systematize, <strong>${categoryCounts.Sweep}</strong> Sweep, <strong>${categoryCounts.Standardize}</strong> Standardize, <strong>${categoryCounts['Self-Discipline']}</strong> Self-Discipline findings.</p>
        <p><strong>Status:</strong> O - Open | C - Closed &nbsp;&nbsp; <strong>Categories:</strong> S1 - Sort, S2 - Systematize, S3 - Sweep, S4 - Standardize, S5 - Self-Discipline</p>`;
    
    const tables = document.querySelectorAll('.table-container');
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || 'Table';
        const table = container.querySelector('table');
        if (table) {
            html += `<div class="table-title">${title.toUpperCase()}</div>`;
            html += '<table><thead><tr>';
            table.querySelectorAll('thead th').forEach(th => {
                html += `<th>${th.textContent.trim()}</th>`;
            });
            html += '</tr></thead><tbody>';
            table.querySelectorAll('tbody tr').forEach(row => {
                html += '<tr>';
                row.querySelectorAll('td').forEach(cell => {
                    const input = cell.querySelector('input, textarea, select');
                    if (input) {
                        let value = '';
                        if (input.tagName === 'SELECT') {
                            value = input.options[input.selectedIndex]?.textContent || '';
                        } else if (input.type === 'date' && input.value) {
                            const d = new Date(input.value);
                            value = `${d.getDate().toString().padStart(2,'0')}/${(d.getMonth()+1).toString().padStart(2,'0')}/${d.getFullYear()}`;
                        } else {
                            value = input.value;
                        }
                        html += `<td>${value || ''}</td>`;
                    } else {
                        html += `<td>${cell.textContent.trim()}</td>`;
                    }
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
        }
    });
    
    html += `<div class="signature-section"><div>Acknowledged by:</div><div class="signature-line">______________________________________</div><div>5S Point Person</div></div>
        <p style="text-align:center; margin-top:50px;">Office 5S Action Plan - Generated on: ${auditDate}</p>
    </body></html>`;
    
    const blob = new Blob([html], { type: 'application/vnd.ms-excel' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${areaAudited}_5S_Action_Plan.xls`;
    link.click();
    URL.revokeObjectURL(link.href);
}

// Make functions globally available
window.saveActionPlanAsExcel = saveActionPlanAsExcel;
window.closeWindow = function() { if (confirm('Close?')) window.close(); };

// Save Action Plan data to database
function syncActionPlanToDatabase() {
    // Get all table data
    const tables = document.querySelectorAll('.table-container');
    const allItems = [];
    
    tables.forEach(container => {
        const title = container.querySelector('p')?.textContent || '';
        let quarter = null;
        
        if (title === 'First Quarter') quarter = 1;
        else if (title === 'Second Quarter') quarter = 2;
        else if (title === 'Third Quarter') quarter = 3;
        else if (title === 'Fourth Quarter') quarter = 4;
        else if (title === 'Previous Audit') quarter = 'previous';
        else return;
        
        const rows = container.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            
            // Get Ref Criteria
            let refCriteria = '';
            const refSelect = cells[1]?.querySelector('select');
            if (refSelect) refCriteria = refSelect.value;
            
            // Get Description
            let description = '';
            const descriptionField = cells[2]?.querySelector('textarea');
            if (descriptionField) description = descriptionField.value;
            
            // Get No. of Findings
            let findings = 0;
            const findingsInput = cells[3]?.querySelector('input');
            if (findingsInput) findings = findingsInput.value;
            
            // Get Target Date (Date Closed)
            let targetDate = '';
            const targetDateInput = cells[4]?.querySelector('input');
            if (targetDateInput) targetDate = targetDateInput.value;
            
            // Get Status
            let status = '';
            const statusSelect = cells[5]?.querySelector('select');
            if (statusSelect) status = statusSelect.value;
            
            // Get For Action
            let forAction = '';
            const forActionSelect = cells[6]?.querySelector('select');
            if (forActionSelect) forAction = forActionSelect.value;
            
            // Only save if there's data
            if (refCriteria || description || findings || targetDate || status || forAction) {
                allItems.push({
                    quarter: quarter,
                    ref_criteria: refCriteria,
                    description: description,
                    findings: findings,
                    target_date: targetDate,
                    status: status === 'open' ? 'open' : (status === 'close' ? 'closed' : 'open'),
                    for_action: forAction
                });
            }
        });
    });
    
    if (allItems.length === 0) return;
    
    fetch('/api/audit/saveActionPlan', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ items: allItems })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) console.log('Action Plan synced to database');
    })
    .catch(error => console.error('Sync action plan error:', error));
}

// Load Action Plan data from database
function loadActionPlanFromDatabase() {
    fetch('/api/audit/loadActionPlan', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.items && data.items.length > 0) {
            console.log('Loading Action Plan from database:', data.items.length, 'items');
            // Merge with existing data if needed
        }
    })
    .catch(error => console.error('Load action plan error:', error));
}