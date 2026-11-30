package com.worldexplorer;

import javax.jws.WebService;
import javax.jws.WebMethod;
import javax.jws.WebParam;

@WebService
public interface IEventService {

    @WebMethod
    String getEventsByPlaceId(
        @WebParam(name = "placeId") int placeId
    );
}