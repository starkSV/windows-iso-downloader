const msApiUrl = "https://www.microsoft.com/software-download-connector/api/"
const parms = "?profile=606624d44113&Locale=en-US&sessionID="
const sessionUrl = "https://vlscppe.microsoft.com/fp/tags?org_id=y6jn8c31&session_id="

const apiUrl = "https://api.gravesoft.dev/msdl/"

const sessionId = document.getElementById('msdl-session-id');
const msContent = document.getElementById('msdl-ms-content');
const pleaseWait = document.getElementById('msdl-please-wait');
const processingError = document.getElementById('msdl-processing-error');

const productsList = document.getElementById('products-list');
const backToProductsDiv = document.getElementById('back-to-products');

const sharedSessionGUID = "47cbc254-4a79-4be6-9866-9c625eb20911";

// PRODUCT DATA (Windows & Office)
const productsData = {
    "48": "Windows 8.1 Single Language (9600.17415) [Archived]",
    "52": "Windows 8.1 (9600.17415) [Archived]",
    "55": "Windows 8.1 N (9600.17415) [Archived]",
    "61": "Windows 8.1 K (9600.17415) [Archived]",
    "62": "Windows 8.1 KN (9600.17415) [Archived]",
    "79": "Windows 10 1507 [Archived]",
    "80": "Windows 10 1507 KN [Archived]",
    "81": "Windows 10 1507 N [Archived]",
    "82": "Windows 10 1507 Single Language [Archived]",
    "99": "Windows 10 1511",
    "104": "Windows 10 1511 KN",
    "105": "Windows 10 1511 N",
    "106": "Windows 10 1511 Single Language",
    "109": "Windows 10 1511 v2",
    "114": "Windows 10 1511 v2 KN",
    "115": "Windows 10 1511 v2 N",
    "116": "Windows 10 1511 v2 Single Language",
    "178": "Windows 10 1511 v3",
    "182": "Windows 10 1511 v3 KN",
    "183": "Windows 10 1511 v3 N",
    "184": "Windows 10 1511 v3 Single Language",
    "244": "Windows 10 1607",
    "245": "Windows 10 1607 N",
    "246": "Windows 10 1607 Single Language",
    "247": "Windows 10 1607 China Get Genuine",
    "361": "Windows 10 1703",
    "362": "Windows 10 1703 N",
    "363": "Windows 10 1703 Single Language",
    "364": "Windows 10 1703 Home China",
    "484": "Windows 10 1709",
    "485": "Windows 10 1709 Home China",
    "488": "Windows 10 Education 1709",
    "491": "Windows 10 IoT Core - Build 16299",
    "578": "Windows 10 IoT Core - Build 17110",
    "590": "Windows 10 IoT Core - Build 17115",
    "637": "Windows 10 1803",
    "638": "Windows 10 1803 Home China",
    "641": "Windows 10 Education 1803",
    "644": "Windows 10 IoT Core - Build 16299",
    "651": "Windows 10 1803_1",
    "652": "Windows 10 1803_1 Home China",
    "655": "Windows 10 Education 1803_1",
    "692": "Windows 10 IoT Core - Build 17672",
    "743": "Windows 10 IoT Core - Build 17686",
    "1019": "Windows 10 1809",
    "1020": "Windows 10 1809 Home China",
    "1021": "Windows 10 Education 1809",
    "1024": "Windows 10 IoT Core - Build 17763",
    "1056": "Windows 10 Education 1809 October",
    "1059": "Windows 10 IoT Core - Build 17763 October",
    "1060": "Windows 10 1809 October",
    "1061": "Windows 10 1809 Home China October",
    "1160": "Windows 10 IoT Core - Build 17763_253",
    "1202": "Windows 10 Education 1809 v2 October",
    "1203": "Windows 10 1809 v2 October",
    "1204": "Windows 10 1809 v2 Home China October",
    "1214": "Windows 10 1903",
    "1215": "Windows 10 1903 Home China",
    "1216": "Windows 10 Education 1903",
    "1384": "Windows 10 1903 V2",
    "1385": "Windows 10 1903 V2 Home China",
    "1386": "Windows 10 Education 1903 V2",
    "1429": "Windows 10 1909",
    "1430": "Windows 10 1909 Home China",
    "1431": "Windows 10 Education 1909",
    "1625": "Windows 10 Education 2004",
    "1626": "Windows 10 2004",
    "1627": "Windows 10 2004 Home China",
    "1805": "Windows 10 Education 20H2",
    "1806": "Windows 10 20H2 Home China",
    "1807": "Windows 10 20H2",
    "1882": "Windows 10 20H2 v2",
    "1883": "Windows 10 20H2 v2 Home China",
    "1884": "Windows 10 Education 20H2 v2",
    "2032": "Windows 10 Education 21H1",
    "2033": "Windows 10 21H1",
    "2034": "Windows 10 21H1 Home China",
    "2069": "Windows 11 21H2",
    "2070": "Windows 11 Home China 21H2",
    "2084": "Windows 10 21H2",
    "2085": "Windows 10 21H2 Home China",
    "2093": "Windows 11 21H2 v1",
    "2094": "Windows 11 21H2 v1 Home China",
    "2370": "Windows 11 22H2 v1",
    "2371": "Windows 11 22H2 v1 Home China",
    "2377": "Windows 10 22H2",
    "2378": "Windows 10 22H2 Home China (19045.2006)",
    "2618": "❤️ Windows 10 22H2 v1 (19045.2965)",
    "2860": "Windows 11 23H2",
    "2861": "Windows 11 23H2 Home China",
    "2935": "Windows 11 23H2 v2 (Build 22631.2861)",
    "2936": "Windows 11 23H2 Home China v2 (Build 22631.2861)",
    "3113": "❤️ Windows 11 24H2 (26100.1742)",
    "3114": "Windows 11 24H2 Home China (26100.1742)",
    "3115": "Windows 11 24H2 Pro China (26100.1742)",
    "3131": "Windows 11 Arm64 24H2 (26100.1742)",
    "3132": "Windows 11 Arm64 24H2 Home China (26100.1742)",
    "3133": "Windows 11 Arm64 24H2 Pro China (26100.1742)",
    "3262": "❤️ Windows 11 25H2 (26200.6584)",
    "3263": "Windows 11 25H2 Home China (26200.6584)",
    "3264": "Windows 11 25H2 Pro China (26200.6584)",
    "3265": "Windows 11 Arm64 25H2 (26200.6584)",
    "3266": "Windows 11 Arm64 25H2 Home China (26200.6584)",
    "3267": "Windows 11 Arm64 25H2 Pro China (26200.6584)",
    
    // Microsoft Office
    "office-2021-pro-en": "Microsoft Office 2021 Professional Plus (English)",
    "office-2021-pro-vi": "Microsoft Office 2021 Professional Plus (Vietnamese)",
    "office-2019-pro-en": "Microsoft Office 2019 Professional Plus (English)",
    "office-2016-pro-en": "Microsoft Office 2016 Professional Plus (English)",
    "m365-personal-en": "Microsoft 365 Personal/Family (English)",
    "win-7": "Windows 7 (All Editions) [Archived]",
    "win-vista": "Windows Vista (All Editions) [Archived]",
    "win-xp": "Windows XP (All Editions) [Archived]"
};

// DIRECT LINKS DIRECTORY (Office CDN & OS.click links)
const directLinks = {
    // Office Official Links
    "office-2021-pro-en": "https://officecdn.microsoft.com/pr/492350f6-3a01-4f97-b9c0-c7c6ddf67d60/media/en-us/ProPlus2021Retail.img",
    "office-2021-pro-vi": "https://officecdn.microsoft.com/pr/492350f6-3a01-4f97-b9c0-c7c6ddf67d60/media/vi-vn/ProPlus2021Retail.img",
    "office-2019-pro-en": "https://officecdn.microsoft.com/pr/492350f6-3a01-4f97-b9c0-c7c6ddf67d60/media/en-us/ProPlus2019Retail.img",
    "office-2016-pro-en": "https://officecdn.microsoft.com/pr/492350f6-3a01-4f97-b9c0-c7c6ddf67d60/media/en-us/ProPlusRetail.img",
    "m365-personal-en": "https://officecdn.microsoft.com/pr/492350f6-3a01-4f97-b9c0-c7c6ddf67d60/media/en-us/O365HomePremRetail.img",
    
    // Third-Party OS.click Database Links for EOL Windows
    "48": "https://os.click/en/Windows:Windows_8.1",
    "52": "https://os.click/en/Windows:Windows_8.1",
    "55": "https://os.click/en/Windows:Windows_8.1",
    "61": "https://os.click/en/Windows:Windows_8.1",
    "62": "https://os.click/en/Windows:Windows_8.1",
    "79": "https://os.click/en/Windows:Windows_10",
    "80": "https://os.click/en/Windows:Windows_10",
    "81": "https://os.click/en/Windows:Windows_10",
    "82": "https://os.click/en/Windows:Windows_10",
    "win-7": "https://os.click/en/Windows:Windows_7",
    "win-vista": "https://os.click/en/Windows:Windows_Vista",
    "win-xp": "https://os.click/en/Windows:Windows_XP"
};

let availableProducts = {};
let sharedSession = false;
let shouldUseSharedSession = true;
let skuId;

function uuidv4() {
    return ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, c =>
        (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16)
    );
}

function updateVars() {
    let id = document.getElementById('product-languages').value;
    if (id == "") {
        document.getElementById('submit-sku').disabled = 1;
        return;
    }
    document.getElementById('submit-sku').disabled = 0;
    return JSON.parse(id)['id'];
}

function langJsonStrToHTML(jsonStr) {
    let json = JSON.parse(jsonStr);
    let container = document.createElement('div');

    let header = document.createElement('h2');
    header.textContent = "Select the product language";
    container.appendChild(header);

    let info = document.createElement('p');
    info.innerHTML = "You'll need to choose the same language when you install Windows. To see what language you're currently using, go to <strong>Time and language</strong> in PC settings or <strong>Region</strong> in Control Panel.";
    container.appendChild(info);

    let select = document.createElement('select');
    select.id = "product-languages";

    let defaultOption = document.createElement('option');
    defaultOption.value = "";
    defaultOption.selected = "selected";
    defaultOption.textContent = "Choose one";
    select.appendChild(defaultOption);

    json.Skus.forEach(sku => {
        let option = document.createElement('option');
        option.value = JSON.stringify({ id: sku.Id });
        option.textContent = sku.LocalizedLanguage;
        select.appendChild(option);
    });

    container.appendChild(select);

    let button = document.createElement('button');
    button.id = "submit-sku";
    button.textContent = "Submit";
    button.disabled = true;
    button.setAttribute("onClick", "getDownload();");

    container.appendChild(button);

    return container.innerHTML;
}

function onLanguageXhrChange() {
    if (!(this.status == 200)) return;
    if (pleaseWait.style.display != "block") return;

    pleaseWait.style.display = "none";
    msContent.style.display = "block";

    let langHtml = langJsonStrToHTML(this.responseText);
    msContent.innerHTML = langHtml

    let submitSku = document.getElementById('submit-sku');
    submitSku.setAttribute("onClick", "getDownload();");

    let prodLang = document.getElementById('product-languages');
    prodLang.setAttribute("onChange", "updateVars();");

    updateVars();
}

function onDownloadsXhrChange() {
    if (!(this.status == 200)) return;

    let response = JSON.parse(this.responseText)
    let wasSuccessful = true;
    
    if (response.Errors || response.ValidationContainer.Errors) {
        processingError.style.display = "block";
        wasSuccessful = false;
    }

    if (pleaseWait.style.display != "block") return;

    if (wasSuccessful) {
        pleaseWait.style.display = "none";
    } else if (!sharedSession && shouldUseSharedSession) {
        useSharedSession();
        return;
    } else {
        getFromServer();
        return;
    }

    msContent.innerHTML = "";
    msContent.style.display = "block";

    if (response.ProductDownloadOptions && response.ProductDownloadOptions.length > 0) {
        response.ProductDownloadOptions.forEach(option => {
            let optionContainer = document.createElement('div');
            let header = document.createElement('h1');
            header.textContent = `Windows 11 ${option.LocalizedLanguage}`

            let downloadButton = document.createElement('a');
            downloadButton.href = option.Uri;
            downloadButton.textContent = `Download ${option.LocalizedProductDisplayName}`;
            downloadButton.target = "_blank";
            optionContainer.appendChild(downloadButton);

            msContent.appendChild(optionContainer);
        });
    } else {
        msContent.innerHTML = "<p>No download options available.</p>";
    }
}

function getFromServer() {
    processingError.style.display = "none";
    let url = apiUrl + "proxy" + "?product_id=" + window.location.hash.substring(1) + "&sku_id=" + skuId;
    let xhr = new XMLHttpRequest();
    xhr.onload = displayResponseFromServer;
    xhr.open("GET", url, true);
    xhr.send();
}

function getFileNameFromLink(link) {
    let raw_link = link.split('?')[0];
    return raw_link.split('/').pop();
}

function displayResponseFromServer() {
    pleaseWait.style.display = "none";
    const response = JSON.parse(this.responseText);

    if (this.status !== 200) {
        processingError.style.display = "block";
        alert(response["Error"])
        return;
    }

    msContent.innerHTML = "";
    msContent.style.display = "block";

    if (response.ProductDownloadOptions && response.ProductDownloadOptions.length > 0) {
        let header = document.createElement('h2');
        header.textContent = `${response.ProductDownloadOptions[0].ProductDisplayName} ${response.ProductDownloadOptions[0].LocalizedLanguage}`
        msContent.appendChild(header);
            
        response.ProductDownloadOptions.forEach(option => {
            let downloadButton = document.createElement('a');
            downloadButton.href = option.Uri;
            downloadButton.textContent = getFileNameFromLink(option.Uri);
            downloadButton.target = "_blank";
            let br = document.createElement('br');
            msContent.appendChild(downloadButton);
            msContent.appendChild(br);
        });
    } else {
        msContent.innerHTML = "<p>No download options available.</p>";
    }
}

function getLanguages(productId) {
    let url = `${msApiUrl}getskuinformationbyproductedition${parms}${sessionId.value}&ProductEditionId=${productId}`;
    let xhr = new XMLHttpRequest();
    xhr.onload = onLanguageXhrChange;
    xhr.open("GET", url, true);
    xhr.send();
}

function getDownload() {
    msContent.style.display = "none";
    pleaseWait.style.display = "block";
    skuId = skuId ? skuId : updateVars();

    let url = `${msApiUrl}GetProductDownloadLinksBySku${parms}${sessionId.value}&SKU=${skuId}`;

    let xhr = new XMLHttpRequest();
    xhr.onload = onDownloadsXhrChange;
    xhr.open("GET", url, true);
    xhr.send();
}

function backToProducts() {
    backToProductsDiv.style.display = 'none';
    productsList.style.display = 'block';
    msContent.style.display = 'none';
    pleaseWait.style.display = 'none';
    processingError.style.display = 'none';

    window.location.hash = "";
    skuId = null;
}

function useSharedSession() {
    sharedSession = true;
    retryDownload();
}

function retryDownload() {
    pleaseWait.style.display = "block";
    processingError.style.display = 'none';
    let productId = window.location.hash.substring(1);
    let url = `${msApiUrl}getskuinformationbyproductedition${parms}${sharedSessionGUID}&ProductEditionId=${productId}`;
    let xhr = new XMLHttpRequest();
    xhr.onload = getDownload;
    xhr.open("GET", url);
    xhr.send();
}

function prepareDownload(id) {
    productsList.style.display = 'none';
    backToProductsDiv.style.display = 'block';
    
    // Check if the ID exists in our directLinks bypass object
    if (directLinks[id]) {
        msContent.innerHTML = "";
        msContent.style.display = "block";
        pleaseWait.style.display = "none";

        let header = document.createElement('h2');
        header.textContent = productsData[id];
        msContent.appendChild(header);
        
        let p = document.createElement('p');
        // Specific wording adjusting for OS.click vs Office Direct Links
        if(id.startsWith("office")) {
            p.textContent = "Click the button below to download the official .IMG installer directly from Microsoft servers.";
        } else {
            p.textContent = "This older Windows version is no longer officially hosted by Microsoft's API. Click the button below to find the archived ISO on os.click.";
        }
        msContent.appendChild(p);

        let downloadButton = document.createElement('a');
        downloadButton.href = directLinks[id];
        downloadButton.textContent = id.startsWith("office") ? "Download File" : "Search os.click Archive";
        downloadButton.target = "_blank";
        
        msContent.appendChild(downloadButton);
    } else {
        // Standard Microsoft API routing for active Windows versions
        pleaseWait.style.display = "block";
        const xhr = new XMLHttpRequest();
        xhr.onerror = () => { getLanguages(id) };
        xhr.open("GET", sessionUrl + sessionId.value, true);
        xhr.send();
    }
}

function addTableElement(table, value, data) {
    let a = document.createElement('a')
    a.href = "#" + value;
    a.setAttribute("onClick", "prepareDownload('" + value + "');"); 
    a.appendChild(document.createTextNode(data[value]))

    let tr = table.insertRow();
    let td = tr.insertCell();
    td.appendChild(a);

    let td2 = tr.insertCell();
    td2.appendChild(document.createTextNode(value))
}

function createTable(data, search) {
    let table = document.getElementById('products-table-body');
    let regex = new RegExp('' + search + '', 'ig');

    table.innerHTML = "";

    for (let value in data) {
        if (typeof data[value] === 'string') {
            if (data[value].match(regex) == null)
                continue;

            addTableElement(table, value, data);
        }
    }
}

function updateResults() {
    let search = document.getElementById('search-products');
    createTable(availableProducts, search.value);
}

function setSearch(query) {
    let search = document.getElementById('search-products');
    search.value = search.value == query ? null : query;
    updateResults();
}

function checkHash() {
    let hash = window.location.hash;
    if (hash.length == 0) return;
    prepareDownload(hash.substring(1))
}

function preparePage(data) {
    availableProducts = data.products ? data.products : data;

    if (!availableProducts || Object.keys(availableProducts).length === 0) {
        pleaseWait.style.display = 'none';
        processingError.style.display = 'block';
        return;
    }

    pleaseWait.style.display = 'none';
    productsList.style.display = 'block';

    updateResults();
    checkHash();
}

sessionId.value = uuidv4();

preparePage(productsData);

let mxhr = new XMLHttpRequest();
mxhr.onload = function () {
    if (this.status != 200) {
        shouldUseSharedSession = false;
    }
};
mxhr.open("GET", apiUrl + "use_shared_session", true);
mxhr.send();