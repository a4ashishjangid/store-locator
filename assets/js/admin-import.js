document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('sl-import-file');
    const startBtn = document.getElementById('sl-start-import');
    const progressWrap = document.getElementById('sl-import-progress-wrap');
    const progressBar = document.getElementById('sl-import-progress-bar');
    const statusText = document.getElementById('sl-import-status-text');
    const logArea = document.getElementById('sl-import-log');
    const dropzone = document.getElementById('sl-dropzone');
    const selectedFilename = document.getElementById('sl-selected-filename');
    const failedWrap = document.getElementById('sl-failed-imports-wrap');
    const failedCsv = document.getElementById('sl-failed-csv');
    const retryBtn = document.getElementById('sl-retry-import');
    const forceImportCb = document.getElementById('sl-force-import');
    const downloadFailedBtn = document.getElementById('sl-download-failed');

    let isImporting = false;
    let selectedFile = null;

    if (!fileInput || !startBtn || !dropzone) return;

    // Dropzone Interactions
    dropzone.addEventListener('click', () => fileInput.click());

    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        
        if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            handleFileSelect(e.dataTransfer.files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files && e.target.files.length > 0) {
            handleFileSelect(e.target.files[0]);
        }
    });

    function handleFileSelect(file) {
        if (file.name.toLowerCase().endsWith('.csv')) {
            selectedFile = file;
            selectedFilename.style.display = 'inline-block';
            selectedFilename.innerText = file.name;
            startBtn.disabled = false;
        } else {
            alert('Please select a valid CSV file.');
            selectedFile = null;
            selectedFilename.style.display = 'none';
            startBtn.disabled = true;
        }
    }

    startBtn.addEventListener('click', function() {
        if (isImporting) return;
        
        if (!selectedFile) {
            alert('Please select a CSV file first.');
            return;
        }

        isImporting = true;
        startBtn.disabled = true;
        progressWrap.style.display = 'block';
        if (failedWrap) failedWrap.style.display = 'none';
        logArea.innerHTML = '';
        progressBar.style.width = '0%';
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const text = e.target.result;
            processCSV(text);
        };
        reader.readAsText(selectedFile);
    });

    function processCSV(text) {
        // Basic CSV parser
        const rows = parseCSV(text);
        if (rows.length < 2) {
            log('Error: File is empty or has no data rows.', 'red');
            finishImport();
            return;
        }

        const headers = rows[0].map(h => h.trim().toLowerCase());
        const dataRows = rows.slice(1).filter(r => r.length > 1 && r[0].trim() !== '');

        if (dataRows.length === 0) {
            log('No valid data rows found.', 'red');
            finishImport();
            return;
        }

        log(`Found ${dataRows.length} locations to import.`);
        
        let currentIndex = 0;
        let successCount = 0;
        let failCount = 0;
        let failedStores = [];
        let failedCSVRows = [];

        function sendNextRow() {
            if (currentIndex >= dataRows.length) {
                log(`Import complete! Successfully imported: ${successCount}. Failed: ${failCount}`, 'green');
                if (failedStores.length > 0) {
                    log(`Failed Imports: ${failedStores.join(', ')}`, 'red');
                    if (failedCsv && failedWrap) {
                        const toCSV = (r) => r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(',');
                        failedCsv.value = toCSV(rows[0]) + '\n' + failedCSVRows.map(toCSV).join('\n');
                        failedWrap.style.display = 'block';
                    }
                }
                finishImport();
                return;
            }

            const row = dataRows[currentIndex];
            // Flexible header matching with common aliases
            const findHeader = (aliases) => {
                for (let a of aliases) {
                    const idx = headers.indexOf(a);
                    if (idx > -1) return idx;
                }
                return -1;
            };

            const nameIdx = findHeader(['_name', 'name', 'store_name', 'store name', 'title']);
            const addressIdx = findHeader(['_address', 'address', 'street_address', 'street address', 'full_address', 'full address']);
            const phoneIdx = findHeader(['_phone', 'phone', 'telephone', 'mobile', 'contact']);
            const catIdx = findHeader(['category', 'dealer_type', 'dealer type', 'type']);
            const stateIdx = findHeader(['state', 'province', 'region']);
            const websiteIdx = findHeader(['website', 'url', 'web', '_website', 'store_website', 'site']);

            const name = nameIdx > -1 ? row[nameIdx] : '';
            const address = addressIdx > -1 ? row[addressIdx] : '';
            const phone = phoneIdx > -1 ? row[phoneIdx] : '';
            const category = catIdx > -1 ? row[catIdx] : '';
            const state = stateIdx > -1 ? row[stateIdx] : '';
            const website = websiteIdx > -1 ? row[websiteIdx] : '';

            statusText.innerText = `${currentIndex + 1} / ${dataRows.length}`;
            progressBar.style.width = `${((currentIndex + 1) / dataRows.length) * 100}%`;

            if (!name || !address) {
                const identifier = name || `Row ${currentIndex + 1}`;
                log(`${identifier}: Skipping, missing name or address.`, 'red');
                failCount++;
                failedStores.push(identifier + ' (Missing data)');
                failedCSVRows.push(row);
                currentIndex++;
                sendNextRow();
                return;
            }

            log(`Importing: ${name}...`);

            // Send via AJAX
            jQuery.post(slImportData.ajaxUrl, {
                action: 'store_locator_import_row',
                nonce: slImportData.nonce,
                name: name,
                address: address,
                phone: phone,
                category: category,
                state: state,
                website: website,
                force: forceImportCb && forceImportCb.checked ? 1 : 0
            }, function(response) {
                if (response.success) {
                    const lat = response.data.lat ? parseFloat(response.data.lat).toFixed(4) : '?';
                    const lng = response.data.lng ? parseFloat(response.data.lng).toFixed(4) : '?';
                    log(`✓ Success: ${name} (Lat: ${lat}, Lng: ${lng})`, 'green');
                    successCount++;
                } else {
                    log(`✗ Failed: ${name} - ${response.data}`, 'red');
                    failCount++;
                    failedStores.push(name);
                    failedCSVRows.push(row);
                }
                
                currentIndex++;
                // Slight delay to be nice to the browser and Nominatim API
                setTimeout(sendNextRow, 1000); 
            }).fail(function() {
                log(`✗ Server error for: ${name}`, 'red');
                failCount++;
                failedStores.push(name);
                failedCSVRows.push(row);
                currentIndex++;
                setTimeout(sendNextRow, 1000);
            });
        }

        sendNextRow();
    }

    function parseCSV(str) {
        const arr = [];
        let quote = false;
        let row = 0;
        let col = 0;

        for (let c = 0; c < str.length; c++) {
            let cc = str[c], nc = str[c+1];
            arr[row] = arr[row] || [];
            arr[row][col] = arr[row][col] || '';

            if (cc == '"' && quote && nc == '"') { 
                arr[row][col] += cc; ++c; continue; 
            }
            if (cc == '"') { 
                quote = !quote; continue; 
            }
            if (cc == ',' && !quote) { 
                ++col; continue; 
            }
            if (cc == '\r' && nc == '\n' && !quote) {
                ++row; col = 0; ++c; continue;
            }
            if (cc == '\n' && !quote) {
                ++row; col = 0; continue;
            }
            if (cc == '\r' && !quote) {
                ++row; col = 0; continue;
            }
            arr[row][col] += cc;
        }
        return arr;
    }

    function log(msg, color = '#64748b') {
        const div = document.createElement('div');
        div.style.color = color;
        div.style.marginBottom = '4px';
        div.innerText = msg;
        logArea.appendChild(div);
        logArea.scrollTop = logArea.scrollHeight;
    }

    function finishImport() {
        isImporting = false;
        startBtn.disabled = true;
        fileInput.value = '';
        selectedFile = null;
        if (selectedFilename) {
            selectedFilename.style.display = 'none';
            selectedFilename.innerText = '';
        }
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', function() {
            if (isImporting) return;
            isImporting = true;
            failedWrap.style.display = 'none';
            logArea.innerHTML = '';
            progressBar.style.width = '0%';
            
            const text = failedCsv.value;
            processCSV(text);
        });
    }

    if (downloadFailedBtn) {
        downloadFailedBtn.addEventListener('click', function() {
            if (!failedCsv || !failedCsv.value) return;
            const blob = new Blob([failedCsv.value], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'failed_imports.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }
});
