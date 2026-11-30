
package com.worldexplorer;

import javax.jws.WebService;

@WebService(
    endpointInterface = "com.worldexplorer.ICountryService",
    serviceName = "CountryInfoService",
    targetNamespace = "http://worldexplorer.com/"
)
public class CountryServiceImpl implements ICountryService {


String[][] countries = {
    {"AF", "Afghanistan", "Kabul", "AFN"},
    {"AL", "Albania", "Tirana", "ALL"},
    {"DZ", "Algeria", "Algiers", "DZD"},
    {"AD", "Andorra", "Andorra la Vella", "EUR"},
    {"AO", "Angola", "Luanda", "AOA"},
    {"AG", "Antigua and Barbuda", "Saint John's", "XCD"},
    {"AR", "Argentina", "Buenos Aires", "ARS"},
    {"AM", "Armenia", "Yerevan", "AMD"},
    {"AU", "Australia", "Canberra", "AUD"},
    {"AT", "Austria", "Vienna", "EUR"},
    {"AZ", "Azerbaijan", "Baku", "AZN"},
    {"BS", "Bahamas", "Nassau", "BSD"},
    {"BH", "Bahrain", "Manama", "BHD"},
    {"BD", "Bangladesh", "Dhaka", "BDT"},
    {"BB", "Barbados", "Bridgetown", "BBD"},
    {"BY", "Belarus", "Minsk", "BYN"},
    {"BE", "Belgium", "Brussels", "EUR"},
    {"BZ", "Belize", "Belmopan", "BZD"},
    {"BJ", "Benin", "Porto-Novo", "XOF"},
    {"BT", "Bhutan", "Thimphu", "BTN"},
    {"BO", "Bolivia", "Sucre", "BOB"},
    {"BA", "Bosnia and Herzegovina", "Sarajevo", "BAM"},
    {"BW", "Botswana", "Gaborone", "BWP"},
    {"BR", "Brazil", "Brasilia", "BRL"},
    {"BN", "Brunei", "Bandar Seri Begawan", "BND"},
    {"BG", "Bulgaria", "Sofia", "EUR"},
    {"BF", "Burkina Faso", "Ouagadougou", "XOF"},
    {"BI", "Burundi", "Gitega", "BIF"},
    {"CV", "Cabo Verde", "Praia", "CVE"},
    {"KH", "Cambodia", "Phnom Penh", "KHR"},
    {"CM", "Cameroon", "Yaounde", "XAF"},
    {"CA", "Canada", "Ottawa", "CAD"},
    {"CF", "Central African Republic", "Bangui", "XAF"},
    {"TD", "Chad", "N'Djamena", "XAF"},
    {"CL", "Chile", "Santiago", "CLP"},
    {"CN", "China", "Beijing", "CNY"},
    {"CO", "Colombia", "Bogota", "COP"},
    {"KM", "Comoros", "Moroni", "KMF"},
    {"CG", "Republic of the Congo", "Brazzaville", "XAF"},
    {"CR", "Costa Rica", "San Jose", "CRC"},
    {"CI", "Cote d'Ivoire", "Yamoussoukro", "XOF"},
    {"HR", "Croatia", "Zagreb", "EUR"},
    {"CU", "Cuba", "Havana", "CUP"},
    {"CY", "Cyprus", "Nicosia", "EUR"},
    {"CZ", "Czechia", "Prague", "CZK"},
    {"KP", "North Korea", "Pyongyang", "KPW"},
    {"CD", "Democratic Republic of the Congo", "Kinshasa", "CDF"},
    {"DK", "Denmark", "Copenhagen", "DKK"},
    {"DJ", "Djibouti", "Djibouti", "DJF"},
    {"DM", "Dominica", "Roseau", "XCD"},
    {"DO", "Dominican Republic", "Santo Domingo", "DOP"},
    {"EC", "Ecuador", "Quito", "USD"},
    {"EG", "Egypt", "Cairo", "EGP"},
    {"SV", "El Salvador", "San Salvador", "USD"},
    {"GQ", "Equatorial Guinea", "Malabo", "XAF"},
    {"ER", "Eritrea", "Asmara", "ERN"},
    {"EE", "Estonia", "Tallinn", "EUR"},
    {"SZ", "Eswatini", "Mbabane", "SZL"},
    {"ET", "Ethiopia", "Addis Ababa", "ETB"},
    {"FJ", "Fiji", "Suva", "FJD"},
    {"FI", "Finland", "Helsinki", "EUR"},
    {"FR", "France", "Paris", "EUR"},
    {"GA", "Gabon", "Libreville", "XAF"},
    {"GM", "Gambia", "Banjul", "GMD"},
    {"GE", "Georgia", "Tbilisi", "GEL"},
    {"DE", "Germany", "Berlin", "EUR"},
    {"GH", "Ghana", "Accra", "GHS"},
    {"GR", "Greece", "Athens", "EUR"},
    {"GD", "Grenada", "Saint George's", "XCD"},
    {"GT", "Guatemala", "Guatemala City", "GTQ"},
    {"GN", "Guinea", "Conakry", "GNF"},
    {"GW", "Guinea-Bissau", "Bissau", "XOF"},
    {"GY", "Guyana", "Georgetown", "GYD"},
    {"HT", "Haiti", "Port-au-Prince", "HTG"},
    {"HN", "Honduras", "Tegucigalpa", "HNL"},
    {"HU", "Hungary", "Budapest", "HUF"},
    {"IS", "Iceland", "Reykjavik", "ISK"},
    {"IN", "India", "New Delhi", "INR"},
    {"ID", "Indonesia", "Jakarta", "IDR"},
    {"IR", "Iran", "Tehran", "IRR"},
    {"IQ", "Iraq", "Baghdad", "IQD"},
    {"IE", "Ireland", "Dublin", "EUR"},
    {"IL", "Israel", "Jerusalem", "ILS"},
    {"IT", "Italy", "Rome", "EUR"},
    {"JM", "Jamaica", "Kingston", "JMD"},
    {"JP", "Japan", "Tokyo", "JPY"},
    {"JO", "Jordan", "Amman", "JOD"},
    {"KZ", "Kazakhstan", "Astana", "KZT"},
    {"KE", "Kenya", "Nairobi", "KES"},
    {"KI", "Kiribati", "South Tarawa", "AUD"},
    {"KW", "Kuwait", "Kuwait City", "KWD"},
    {"KG", "Kyrgyzstan", "Bishkek", "KGS"},
    {"LA", "Laos", "Vientiane", "LAK"},
    {"LV", "Latvia", "Riga", "EUR"},
    {"LB", "Lebanon", "Beirut", "LBP"},
    {"LS", "Lesotho", "Maseru", "LSL"},
    {"LR", "Liberia", "Monrovia", "LRD"},
    {"LY", "Libya", "Tripoli", "LYD"},
    {"LI", "Liechtenstein", "Vaduz", "CHF"},
    {"LT", "Lithuania", "Vilnius", "EUR"},
    {"LU", "Luxembourg", "Luxembourg", "EUR"},
    {"MG", "Madagascar", "Antananarivo", "MGA"},
    {"MW", "Malawi", "Lilongwe", "MWK"},
    {"MY", "Malaysia", "Kuala Lumpur", "MYR"},
    {"MV", "Maldives", "Male", "MVR"},
    {"ML", "Mali", "Bamako", "XOF"},
    {"MT", "Malta", "Valletta", "EUR"},
    {"MH", "Marshall Islands", "Majuro", "USD"},
    {"MR", "Mauritania", "Nouakchott", "MRU"},
    {"MU", "Mauritius", "Port Louis", "MUR"},
    {"MX", "Mexico", "Mexico City", "MXN"},
    {"FM", "Micronesia", "Palikir", "USD"},
    {"MD", "Moldova", "Chisinau", "MDL"},
    {"MC", "Monaco", "Monaco", "EUR"},
    {"MN", "Mongolia", "Ulaanbaatar", "MNT"},
    {"ME", "Montenegro", "Podgorica", "EUR"},
    {"MA", "Morocco", "Rabat", "MAD"},
    {"MZ", "Mozambique", "Maputo", "MZN"},
    {"MM", "Myanmar", "Naypyidaw", "MMK"},
    {"NA", "Namibia", "Windhoek", "NAD"},
    {"NR", "Nauru", "Yaren", "AUD"},
    {"NP", "Nepal", "Kathmandu", "NPR"},
    {"NL", "Netherlands", "Amsterdam", "EUR"},
    {"NZ", "New Zealand", "Wellington", "NZD"},
    {"NI", "Nicaragua", "Managua", "NIO"},
    {"NE", "Niger", "Niamey", "XOF"},
    {"NG", "Nigeria", "Abuja", "NGN"},
    {"MK", "North Macedonia", "Skopje", "MKD"},
    {"NO", "Norway", "Oslo", "NOK"},
    {"OM", "Oman", "Muscat", "OMR"},
    {"PK", "Pakistan", "Islamabad", "PKR"},
    {"PW", "Palau", "Ngerulmud", "USD"},
    {"PS", "Palestine", "Ramallah", "ILS"},
    {"PA", "Panama", "Panama City", "PAB"},
    {"PG", "Papua New Guinea", "Port Moresby", "PGK"},
    {"PY", "Paraguay", "Asuncion", "PYG"},
    {"PE", "Peru", "Lima", "PEN"},
    {"PH", "Philippines", "Manila", "PHP"},
    {"PL", "Poland", "Warsaw", "PLN"},
    {"PT", "Portugal", "Lisbon", "EUR"},
    {"QA", "Qatar", "Doha", "QAR"},
    {"KR", "South Korea", "Seoul", "KRW"},
    {"RO", "Romania", "Bucharest", "RON"},
    {"RU", "Russia", "Moscow", "RUB"},
    {"RW", "Rwanda", "Kigali", "RWF"},
    {"KN", "Saint Kitts and Nevis", "Basseterre", "XCD"},
    {"LC", "Saint Lucia", "Castries", "XCD"},
    {"VC", "Saint Vincent and the Grenadines", "Kingstown", "XCD"},
    {"WS", "Samoa", "Apia", "WST"},
    {"SM", "San Marino", "San Marino", "EUR"},
    {"ST", "Sao Tome and Principe", "Sao Tome", "STN"},
    {"SA", "Saudi Arabia", "Riyadh", "SAR"},
    {"SN", "Senegal", "Dakar", "XOF"},
    {"RS", "Serbia", "Belgrade", "RSD"},
    {"SC", "Seychelles", "Victoria", "SCR"},
    {"SL", "Sierra Leone", "Freetown", "SLE"},
    {"SG", "Singapore", "Singapore", "SGD"},
    {"SK", "Slovakia", "Bratislava", "EUR"},
    {"SI", "Slovenia", "Ljubljana", "EUR"},
    {"SB", "Solomon Islands", "Honiara", "SBD"},
    {"SO", "Somalia", "Mogadishu", "SOS"},
    {"ZA", "South Africa", "Pretoria", "ZAR"},
    {"SS", "South Sudan", "Juba", "SSP"},
    {"ES", "Spain", "Madrid", "EUR"},
    {"LK", "Sri Lanka", "Sri Jayawardenepura Kotte", "LKR"},
    {"SD", "Sudan", "Khartoum", "SDG"},
    {"SR", "Suriname", "Paramaribo", "SRD"},
    {"SE", "Sweden", "Stockholm", "SEK"},
    {"CH", "Switzerland", "Bern", "CHF"},
    {"SY", "Syria", "Damascus", "SYP"},
    {"TJ", "Tajikistan", "Dushanbe", "TJS"},
    {"TZ", "Tanzania", "Dodoma", "TZS"},
    {"TH", "Thailand", "Bangkok", "THB"},
    {"TL", "Timor-Leste", "Dili", "USD"},
    {"TG", "Togo", "Lome", "XOF"},
    {"TO", "Tonga", "Nuku'alofa", "TOP"},
    {"TT", "Trinidad and Tobago", "Port of Spain", "TTD"},
    {"TN", "Tunisia", "Tunis", "TND"},
    {"TR", "Turkey", "Ankara", "TRY"},
    {"TM", "Turkmenistan", "Ashgabat", "TMT"},
    {"TV", "Tuvalu", "Funafuti", "AUD"},
    {"UG", "Uganda", "Kampala", "UGX"},
    {"UA", "Ukraine", "Kyiv", "UAH"},
    {"AE", "United Arab Emirates", "Abu Dhabi", "AED"},
    {"GB", "United Kingdom", "London", "GBP"},
    {"US", "United States", "Washington, D.C.", "USD"},
    {"UY", "Uruguay", "Montevideo", "UYU"},
    {"UZ", "Uzbekistan", "Tashkent", "UZS"},
    {"VU", "Vanuatu", "Port Vila", "VUV"},
    {"VA", "Vatican City", "Vatican City", "EUR"},
    {"VE", "Venezuela", "Caracas", "VES"},
    {"VN", "Vietnam", "Hanoi", "VND"},
    {"YE", "Yemen", "Sana'a", "YER"},
    {"ZM", "Zambia", "Lusaka", "ZMW"},
    {"ZW", "Zimbabwe", "Harare", "ZWG"}
};


    public String CapitalCity(String code) {
        for (String[] c : countries) {
            if (c[0].equalsIgnoreCase(code))
                return c[2];
        }
        return "Country not found";
    }

    public String CountryName(String code) {
        for (String[] c : countries) {
            if (c[0].equalsIgnoreCase(code))
                return c[1];
        }
        return "Country not found";
    }

    public String CountryCurrency(String code) {
        for (String[] c : countries) {
            if (c[0].equalsIgnoreCase(code))
                return c[3];
        }
        return "Country not found";
    }

    public String CurrencyName(String code) {
        switch (code.toUpperCase()) {
            case "TND": return "Tunisian Dinar";
            case "EUR": return "Euro";
            case "JPY": return "Japanese Yen";
            case "CAD": return "Canadian Dollar";
            case "BRL": return "Brazilian Real";
            default: return "Currency not found";
        }
    }

    public String CountryFlag(String code) {
        return "https://flagcdn.com/w320/" + code.toLowerCase() + ".png";
    }

    public String FullCountryInfo(String code) {
        for (String[] c : countries) {
            if (c[0].equalsIgnoreCase(code)) {
                return "Code: " + c[0]
                    + ", Country: " + c[1]
                    + ", Capital: " + c[2]
                    + ", Currency: " + c[3];
            }
        }
        return "Country not found";
    }

    public String ListOfCountryNamesByCode() {
        String result = "";
        for (String[] c : countries) {
            result += c[0] + " - " + c[1] + "\n";
        }
        return result;
    }

    public String ListOfContinentsByName() {
        return "Africa, Europe, Asia, North America, South America";
    }
}
