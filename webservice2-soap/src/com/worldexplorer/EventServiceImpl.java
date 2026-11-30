
package com.worldexplorer;

import javax.jws.WebService;
import javax.jws.WebMethod;
import javax.jws.WebParam;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;

@WebService(
    endpointInterface = "com.worldexplorer.IEventService",
    serviceName = "EventService"
)
public class EventServiceImpl implements IEventService {

    // PostgreSQL connection settings
    private static final String DB_URL =
        "jdbc:postgresql://localhost:5432/catalogue";

    private static final String DB_USER = "postgres";
    private static final String DB_PASSWORD = "postgrespw";

    @Override
    @WebMethod
    public String getEventsByPlaceId(
            @WebParam(name = "placeId") int placeId) {

        String sql =
            "SELECT e.id, " +
            "e.place_id, " +
            "e.name, " +
            "e.description, " +
            "e.event_date, " +
            "e.location, " +
            "p.name AS place_name " +
            "FROM events e " +
            "JOIN places p ON p.id = e.place_id " +
            "WHERE e.place_id = ? " +
            "ORDER BY e.event_date";

        StringBuilder json = new StringBuilder("[");
        boolean first = true;

        try {
            // Explicitly load PostgreSQL JDBC driver
            Class.forName("org.postgresql.Driver");

            try (
                Connection conn = DriverManager.getConnection(
                    DB_URL,
                    DB_USER,
                    DB_PASSWORD
                );

                PreparedStatement stmt = conn.prepareStatement(sql)
            ) {

                stmt.setInt(1, placeId);

                try (ResultSet rs = stmt.executeQuery()) {

                    while (rs.next()) {

                        if (!first) {
                            json.append(",");
                        }

                        first = false;

                        json.append("{")
                            .append("\"id\":")
                            .append(rs.getInt("id"))
                            .append(",")

                            .append("\"place_id\":")
                            .append(rs.getInt("place_id"))
                            .append(",")

                            .append("\"name\":\"")
                            .append(escape(rs.getString("name")))
                            .append("\",")

                            .append("\"description\":\"")
                            .append(escape(rs.getString("description")))
                            .append("\",")

                            .append("\"event_date\":\"")
                            .append(escape(rs.getString("event_date")))
                            .append("\",")

                            .append("\"location\":\"")
                            .append(escape(rs.getString("location")))
                            .append("\",")

                            .append("\"place_name\":\"")
                            .append(escape(rs.getString("place_name")))
                            .append("\"")

                            .append("}");
                    }
                }
            }

            json.append("]");

            return json.toString();

        } catch (Exception e) {

            return "{\"error\":\""
                + escape(e.getMessage())
                + "\"}";
        }
    }

    // Escape special characters for valid JSON
    private String escape(String value) {

        if (value == null) {
            return "";
        }

        return value
            .replace("\\", "\\\\")
            .replace("\"", "\\\"")
            .replace("\n", "\\n")
            .replace("\r", "\\r")
            .replace("\t", "\\t");
    }
}
