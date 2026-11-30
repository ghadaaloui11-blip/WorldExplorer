
package com.worldexplorer;

import javax.jws.WebService;
import javax.jws.WebMethod;
import javax.jws.WebParam;

@WebService(
    name = "CountryInfoService",
    targetNamespace = "http://worldexplorer.com/"
)
public interface ICountryService {

    @WebMethod
    String CapitalCity(@WebParam(name = "sCountryISOCode") String code);

    @WebMethod
    String CountryName(@WebParam(name = "sCountryISOCode") String code);

    @WebMethod
    String CountryCurrency(@WebParam(name = "sCountryISOCode") String code);

    @WebMethod
    String CurrencyName(@WebParam(name = "sCurrencyISOCode") String code);

    @WebMethod
    String CountryFlag(@WebParam(name = "sCountryISOCode") String code);

    @WebMethod
    String FullCountryInfo(@WebParam(name = "sCountryISOCode") String code);

    @WebMethod
    String ListOfCountryNamesByCode();

    @WebMethod
    String ListOfContinentsByName();
}
