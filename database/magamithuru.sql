--
-- PostgreSQL database dump
--

\restrict ind9ELTsGLYg5VGAAhxDKODSKy6ceEydyS5rzqMkEX2yrW7vr80b2zEsnm6m1Xh

-- Dumped from database version 18.3
-- Dumped by pg_dump version 18.3

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = on;

--
-- Ensure application and RLS roles exist when restoring to a fresh PostgreSQL server
--
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'admin_role') THEN
        CREATE ROLE admin_role NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'driver_role') THEN
        CREATE ROLE driver_role NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'passenger_role') THEN
        CREATE ROLE passenger_role NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'nimal1') THEN
        CREATE ROLE nimal1 NOLOGIN;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'magamithuru_app') THEN
        CREATE ROLE magamithuru_app LOGIN PASSWORD 'MagaMithuru@2026';
    END IF;
END
$$;

GRANT admin_role, driver_role, passenger_role TO magamithuru_app;

--
-- Name: pgcrypto; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pgcrypto WITH SCHEMA public;


--
-- Name: EXTENSION pgcrypto; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION pgcrypto IS 'cryptographic functions';


--
-- Name: accept_ride_request(integer, integer); Type: PROCEDURE; Schema: public; Owner: -
--

CREATE PROCEDURE public.accept_ride_request(IN p_ride_id integer, IN p_user_id integer)
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_driver_id INTEGER;
    v_rows_affected INTEGER;
BEGIN
    -- Look up driver_id for the authenticated user
    SELECT driver_id INTO v_driver_id FROM public.driver WHERE user_id = p_user_id;

    -- Atomically claim the ride if it is still pending ('requested')
    UPDATE public.ride 
    SET status = 'accepted', driver_id = v_driver_id 
    WHERE ride_id = p_ride_id AND status = 'requested';

    -- Check affected row count
    GET DIAGNOSTICS v_rows_affected = ROW_COUNT;

    -- Mark driver unavailable once the ride is claimed
    IF v_rows_affected > 0 THEN
        UPDATE public.driver 
        SET is_available = FALSE 
        WHERE driver_id = v_driver_id;
    ELSE
        -- Prevent duplicate claims when another driver already accepted
        RAISE EXCEPTION 'Sorry, this ride has already been accepted by another driver!';
    END IF;

    COMMIT; -- Commit changes and release row locks
END;
$$;


--
-- Name: check_user_login(character varying, text); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.check_user_login(p_email character varying, p_password text) RETURNS TABLE(out_user_id integer, out_user_type character varying, out_is_password_reset boolean)
    LANGUAGE plpgsql SECURITY DEFINER
    AS $$
BEGIN
    RETURN QUERY
    SELECT user_id, user_type, is_password_reset
    FROM public.app_user
    WHERE LOWER(email) = LOWER(p_email)
      AND password_hash = crypt(p_password, password_hash);
END;
$$;


--
-- Name: complete_ride_and_payment(integer, character varying); Type: PROCEDURE; Schema: public; Owner: -
--

CREATE PROCEDURE public.complete_ride_and_payment(IN p_ride_id integer, IN p_payment_method character varying)
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_fare NUMERIC(10,2);
    v_driver_id INTEGER;
    v_rows_affected INTEGER;
BEGIN
    -- Load fare and driver for the ride
    SELECT fare, driver_id INTO v_fare, v_driver_id FROM public.ride WHERE ride_id = p_ride_id;

    -- Atomically transition accepted ride to completed
    UPDATE public.ride 
    SET status = 'completed' 
    WHERE ride_id = p_ride_id AND status = 'accepted';

    -- Verify row was updated
    GET DIAGNOSTICS v_rows_affected = ROW_COUNT;

    IF v_rows_affected > 0 THEN
        -- Record completed payment
        INSERT INTO public.payment (ride_id, amount, payment_method, status)
        VALUES (p_ride_id, v_fare, p_payment_method, 'completed');

        -- Mark driver available again
        IF v_driver_id IS NOT NULL THEN
            UPDATE public.driver 
            SET is_available = TRUE 
            WHERE driver_id = v_driver_id;
        END IF;
    ELSE
        -- Raise error if ride was not in accepted state
        RAISE EXCEPTION 'Ride could not be completed. It may already be finished or was not accepted.';
    END IF;

    COMMIT;
END;
$$;


--
-- Name: create_ride_request(integer, character varying, character varying, character varying); Type: PROCEDURE; Schema: public; Owner: -
--

CREATE PROCEDURE public.create_ride_request(IN p_user_id integer, IN p_pickup character varying, IN p_drop character varying, IN p_vehicle_type character varying)
    LANGUAGE plpgsql SECURITY DEFINER
    AS $$
DECLARE
    v_passenger_id INTEGER;
    v_distance NUMERIC(5,2);
    v_base_fare NUMERIC(10,2) := 0;
    v_per_km_rate NUMERIC(10,2) := 0;
    v_calculated_fare NUMERIC(10,2);
BEGIN
    -- Look up passenger_id for the requesting user
    SELECT passenger_id INTO v_passenger_id FROM public.passenger WHERE user_id = p_user_id;
    
    -- Look up distance for the city pair
    SELECT distance_km INTO v_distance FROM public.city_route 
    WHERE (LOWER(start_location) = LOWER(p_pickup) AND LOWER(end_location) = LOWER(p_drop))
       OR (LOWER(start_location) = LOWER(p_drop) AND LOWER(end_location) = LOWER(p_pickup));
       
    IF v_distance IS NULL THEN v_distance := 5.00; END IF;
    
    -- Fetch vehicle base fare and per-km rate
    SELECT COALESCE(base_fare, 0), COALESCE(per_km_rate, 0) INTO v_base_fare, v_per_km_rate 
    FROM public.vehicle_type WHERE LOWER(type_name) = LOWER(p_vehicle_type);
    
    v_calculated_fare := v_base_fare + (v_distance * v_per_km_rate);
    
    -- Insert new pending ride request
    INSERT INTO public.ride (passenger_id, pickup_location, drop_location, status, fare)
    VALUES (v_passenger_id, p_pickup, p_drop, 'requested', v_calculated_fare);

END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: ride; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ride (
    ride_id integer NOT NULL,
    passenger_id integer,
    driver_id integer,
    pickup_location character varying(255) NOT NULL,
    drop_location character varying(255) NOT NULL,
    status character varying(20) DEFAULT 'requested'::character varying,
    fare numeric(10,2),
    requested_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ride_status_check CHECK (((status)::text = ANY ((ARRAY['requested'::character varying, 'accepted'::character varying, 'ongoing'::character varying, 'completed'::character varying, 'cancelled'::character varying])::text[])))
);


--
-- Name: get_driver_rides_only(numeric); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.get_driver_rides_only(p_date numeric) RETURNS SETOF public.ride
    LANGUAGE plpgsql
    AS $$
BEGIN
    RETURN QUERY
    -- Return rides matching the requested timestamp
    SELECT * FROM public.ride fare    
    WHERE  requested_at = p_date;
END;
$$;


--
-- Name: log_system_changes(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.log_system_changes() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    -- Log updates and deletions on app_user
    IF TG_TABLE_NAME = 'app_user' THEN
        INSERT INTO public.audit_log (table_name, action, user_id, details)
        VALUES (
            'app_user', 
            TG_OP, 
            OLD.user_id, 
            'User Profile: ' || COALESCE(OLD.first_name, '') || ' ' || COALESCE(OLD.last_name, '') || ' was ' || TG_OP
        );
        
    -- Log updates and deletions on ride
    ELSIF TG_TABLE_NAME = 'ride' THEN
        INSERT INTO public.audit_log (table_name, action, user_id, details)
        VALUES (
            'ride', 
            TG_OP, 
            OLD.passenger_id,
            'Ride ID #' || OLD.ride_id || ' from ' || OLD.pickup_location || ' to ' || OLD.drop_location || ' was ' || TG_OP
        );
    END IF;
    
    RETURN NULL;
END;
$$;


--
-- Name: log_user_changes(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.log_user_changes() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    INSERT INTO public.audit_log (table_name, action, user_id, details)
    VALUES ('app_user', TG_OP, OLD.user_id, 'User data modified or deleted');
    RETURN NULL;
END;
$$;


--
-- Name: register_new_user(character varying, character varying, character varying, character varying, text, character varying, character varying, character varying, character varying, character varying, character varying); Type: PROCEDURE; Schema: public; Owner: -
--

CREATE PROCEDURE public.register_new_user(IN p_first_name character varying, IN p_last_name character varying, IN p_email character varying, IN p_phone character varying, IN p_password_text text, IN p_user_type character varying, IN p_license_number character varying DEFAULT NULL::character varying, IN p_vehicle_type character varying DEFAULT NULL::character varying, IN p_plate_number character varying DEFAULT NULL::character varying, IN p_model character varying DEFAULT NULL::character varying, IN p_color character varying DEFAULT NULL::character varying)
    LANGUAGE plpgsql
    AS $$
DECLARE
    v_new_user_id INTEGER;
    v_new_driver_id INTEGER;
    v_vehicle_type_id INTEGER;
BEGIN
    -- Insert base user record with pgcrypto bcrypt password hash
    INSERT INTO public.app_user (first_name, last_name, email, phone, password_hash, user_type)
    VALUES (p_first_name, p_last_name, p_email, p_phone, crypt(p_password_text, gen_salt('bf')), p_user_type)
    RETURNING user_id INTO v_new_user_id;

    -- Create role-specific profile and vehicle records
    IF p_user_type = 'passenger' THEN
        INSERT INTO public.passenger (user_id, rating)
        VALUES (v_new_user_id, 5.00);
        
    ELSIF p_user_type = 'driver' THEN
        IF p_license_number IS NULL OR p_license_number = '' OR p_plate_number IS NULL OR p_plate_number = '' THEN
            RAISE EXCEPTION 'Driver registration requires license and vehicle details.';
        END IF;
        
        INSERT INTO public.driver (user_id, license_number, is_available, rating)
        VALUES (v_new_user_id, p_license_number, TRUE, 5.00)
        RETURNING driver_id INTO v_new_driver_id;

        SELECT type_id INTO v_vehicle_type_id 
        FROM public.vehicle_type 
        WHERE LOWER(type_name) = LOWER(p_vehicle_type);

        INSERT INTO public.vehicle (driver_id, type_id, plate_number, model, color)
        VALUES (v_new_driver_id, v_vehicle_type_id, p_plate_number, p_model, p_color);
    END IF;

    COMMIT;
END;
$$;


--
-- Name: admin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.admin (
    admin_id integer NOT NULL,
    name character varying(100) NOT NULL,
    user_id integer
);


--
-- Name: admin_admin_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.admin_admin_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: admin_admin_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.admin_admin_id_seq OWNED BY public.admin.admin_id;


--
-- Name: app_user; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.app_user (
    user_id integer NOT NULL,
    first_name character varying(50) NOT NULL,
    last_name character varying(50) NOT NULL,
    email character varying(100) NOT NULL,
    phone character varying(15) NOT NULL,
    password_hash text NOT NULL,
    user_type character varying(20) NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    is_password_reset boolean DEFAULT false,
    CONSTRAINT app_user_user_type_check CHECK (((user_type)::text = ANY ((ARRAY['admin'::character varying, 'driver'::character varying, 'passenger'::character varying])::text[])))
);

ALTER TABLE ONLY public.app_user FORCE ROW LEVEL SECURITY;


--
-- Name: app_user_user_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.app_user_user_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: app_user_user_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.app_user_user_id_seq OWNED BY public.app_user.user_id;


--
-- Name: audit_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_log (
    log_id integer NOT NULL,
    table_name character varying(50),
    action character varying(10),
    user_id integer,
    changed_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    details text
);


--
-- Name: audit_log_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_log_log_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_log_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_log_log_id_seq OWNED BY public.audit_log.log_id;


--
-- Name: city_route; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.city_route (
    route_id integer NOT NULL,
    start_location character varying(255) NOT NULL,
    end_location character varying(255) NOT NULL,
    distance_km numeric(5,2) NOT NULL
);


--
-- Name: city_route_route_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.city_route_route_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: city_route_route_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.city_route_route_id_seq OWNED BY public.city_route.route_id;


--
-- Name: driver; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.driver (
    driver_id integer NOT NULL,
    user_id integer,
    license_number character varying(50) NOT NULL,
    is_available boolean DEFAULT true,
    rating numeric(3,2) DEFAULT 5.00,
    current_city character varying(100) DEFAULT 'maharagama'::character varying
);


--
-- Name: driver_driver_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.driver_driver_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: driver_driver_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.driver_driver_id_seq OWNED BY public.driver.driver_id;


--
-- Name: passenger; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.passenger (
    passenger_id integer NOT NULL,
    user_id integer,
    rating numeric(3,2) DEFAULT 5.00
);


--
-- Name: passenger_passenger_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.passenger_passenger_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: passenger_passenger_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.passenger_passenger_id_seq OWNED BY public.passenger.passenger_id;


--
-- Name: payment; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment (
    payment_id integer NOT NULL,
    ride_id integer,
    amount numeric(10,2) NOT NULL,
    payment_method character varying(20) NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying,
    paid_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT payment_payment_method_check CHECK (((payment_method)::text = ANY ((ARRAY['cash'::character varying, 'card'::character varying])::text[])))
);


--
-- Name: payment_payment_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_payment_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_payment_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_payment_id_seq OWNED BY public.payment.payment_id;


--
-- Name: promotion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.promotion (
    promo_id integer NOT NULL,
    promo_code character varying(20) NOT NULL,
    discount_percentage numeric(5,2) NOT NULL,
    expiry_date date NOT NULL
);


--
-- Name: promotion_promo_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.promotion_promo_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: promotion_promo_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.promotion_promo_id_seq OWNED BY public.promotion.promo_id;


--
-- Name: review; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.review (
    review_id integer NOT NULL,
    ride_id integer,
    reviewer_id integer,
    rating integer NOT NULL,
    comment text,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT review_rating_check CHECK (((rating >= 1) AND (rating <= 5)))
);


--
-- Name: review_review_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.review_review_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: review_review_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.review_review_id_seq OWNED BY public.review.review_id;


--
-- Name: ride_ride_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ride_ride_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ride_ride_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ride_ride_id_seq OWNED BY public.ride.ride_id;


--
-- Name: service_zone; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.service_zone (
    zone_id integer NOT NULL,
    zone_name character varying(100) NOT NULL,
    city character varying(50) NOT NULL
);


--
-- Name: service_zone_zone_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.service_zone_zone_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: service_zone_zone_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.service_zone_zone_id_seq OWNED BY public.service_zone.zone_id;


--
-- Name: vehicle; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vehicle (
    vehicle_id integer NOT NULL,
    driver_id integer,
    type_id integer,
    plate_number character varying(20) NOT NULL,
    model character varying(50),
    color character varying(20)
);


--
-- Name: vehicle_type; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vehicle_type (
    type_id integer NOT NULL,
    type_name character varying(30) NOT NULL,
    base_fare numeric(10,2) NOT NULL,
    per_km_rate numeric(10,2) NOT NULL
);


--
-- Name: vehicle_type_type_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vehicle_type_type_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vehicle_type_type_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vehicle_type_type_id_seq OWNED BY public.vehicle_type.type_id;


--
-- Name: vehicle_vehicle_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vehicle_vehicle_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vehicle_vehicle_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vehicle_vehicle_id_seq OWNED BY public.vehicle.vehicle_id;


--
-- Name: admin admin_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin ALTER COLUMN admin_id SET DEFAULT nextval('public.admin_admin_id_seq'::regclass);


--
-- Name: app_user user_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.app_user ALTER COLUMN user_id SET DEFAULT nextval('public.app_user_user_id_seq'::regclass);


--
-- Name: audit_log log_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_log ALTER COLUMN log_id SET DEFAULT nextval('public.audit_log_log_id_seq'::regclass);


--
-- Name: city_route route_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.city_route ALTER COLUMN route_id SET DEFAULT nextval('public.city_route_route_id_seq'::regclass);


--
-- Name: driver driver_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driver ALTER COLUMN driver_id SET DEFAULT nextval('public.driver_driver_id_seq'::regclass);


--
-- Name: passenger passenger_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passenger ALTER COLUMN passenger_id SET DEFAULT nextval('public.passenger_passenger_id_seq'::regclass);


--
-- Name: payment payment_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment ALTER COLUMN payment_id SET DEFAULT nextval('public.payment_payment_id_seq'::regclass);


--
-- Name: promotion promo_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promotion ALTER COLUMN promo_id SET DEFAULT nextval('public.promotion_promo_id_seq'::regclass);


--
-- Name: review review_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review ALTER COLUMN review_id SET DEFAULT nextval('public.review_review_id_seq'::regclass);


--
-- Name: ride ride_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ride ALTER COLUMN ride_id SET DEFAULT nextval('public.ride_ride_id_seq'::regclass);


--
-- Name: service_zone zone_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_zone ALTER COLUMN zone_id SET DEFAULT nextval('public.service_zone_zone_id_seq'::regclass);


--
-- Name: vehicle vehicle_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle ALTER COLUMN vehicle_id SET DEFAULT nextval('public.vehicle_vehicle_id_seq'::regclass);


--
-- Name: vehicle_type type_id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle_type ALTER COLUMN type_id SET DEFAULT nextval('public.vehicle_type_type_id_seq'::regclass);


--
-- Data for Name: admin; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.admin (admin_id, name, user_id) FROM stdin;
\.


--
-- Data for Name: app_user; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.app_user (user_id, first_name, last_name, email, phone, password_hash, user_type, created_at, is_password_reset) FROM stdin;
11	hashi	karu	hashi@driver.com	076219050	$2a$06$hRpxaH2l3Q22QE4t0YLDQux3jncAo6oSiOUU.8p6fbr7G0Dyduw2O	driver	2026-08-02 20:57:20.220041	t
12	riyu	riyu	riyu@driver.com	0762118989	$2a$06$qa8C7iCYI3o8WFUW61dcrO/fzs4ev7k0TGAr2BoyZfwwc9C1Silw6	driver	2026-08-04 09:46:13.205941	f
13	yuu	yuu	yuupassenger@gmail.com	0145678	$2a$06$maDjyMVP4IPE8/qMnnSJaua0deBS.UlIrMa/fEFtNqZ8YJCsMeN5a	passenger	2026-08-06 08:44:49.367341	f
1	Sithum	Admin	sithum@magamithuru.com	0771234567	$2a$06$etKlbtVT2bbPSktAS/p5EuPaN04nuhKMdDMAB5LWKR3CV3g.Jooma	admin	2026-07-10 22:03:59.027131	t
2	Kamal	Driver	kamal@driver.com	0710000001	$2a$06$fowuAXK7nI1XdC.RLxbGDujrZm/ujCfwE6NhbhU5M45FoxSSSoRGW	driver	2026-07-10 22:03:59.044353	t
3	Nimal	Passenger	nimal@passenger.com	0710000002	$2a$06$65rApUIWIktx6iaQLChMIOPZxQIwOXCFBaA6DgKdj/l3277ktmB6y	passenger	2026-07-10 22:03:59.058222	t
\.


--
-- Data for Name: audit_log; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.audit_log (log_id, table_name, action, user_id, changed_at, details) FROM stdin;
1	app_user	UPDATE	1	2026-07-10 22:03:59.074729	User data modified or deleted
2	app_user	UPDATE	2	2026-07-10 22:03:59.074729	User data modified or deleted
3	app_user	UPDATE	3	2026-07-10 22:03:59.074729	User data modified or deleted
4	app_user	UPDATE	4	2026-07-10 22:51:53.063596	User data modified or deleted
5	app_user	UPDATE	4	2026-07-11 00:10:50.510504	User data modified or deleted
6	app_user	UPDATE	4	2026-07-11 00:22:26.110924	User data modified or deleted
7	app_user	UPDATE	4	2026-07-11 00:22:49.02724	User data modified or deleted
8	app_user	UPDATE	4	2026-07-11 00:27:20.753836	User data modified or deleted
9	app_user	UPDATE	4	2026-07-11 00:27:43.378913	User data modified or deleted
10	app_user	DELETE	4	2026-07-11 00:28:09.931516	User data modified or deleted
11	app_user	UPDATE	3	2026-07-11 00:45:18.362849	User data modified or deleted
12	app_user	UPDATE	3	2026-07-11 00:45:26.642665	User data modified or deleted
13	app_user	UPDATE	3	2026-07-11 00:47:58.36979	User data modified or deleted
14	app_user	UPDATE	3	2026-07-11 01:17:44.716649	User data modified or deleted
15	app_user	UPDATE	3	2026-07-11 01:18:05.575066	User data modified or deleted
16	app_user	UPDATE	2	2026-07-11 01:18:17.060013	User data modified or deleted
17	app_user	UPDATE	5	2026-07-11 01:21:13.066491	User data modified or deleted
18	app_user	UPDATE	5	2026-07-11 01:22:10.558616	User data modified or deleted
19	app_user	DELETE	5	2026-07-11 01:22:28.800364	User data modified or deleted
20	app_user	UPDATE	9	2026-07-11 01:30:51.852478	User data modified or deleted
21	app_user	UPDATE	9	2026-07-11 01:31:29.51861	User data modified or deleted
22	app_user	DELETE	9	2026-07-11 01:31:41.995132	User data modified or deleted
23	app_user	DELETE	10	2026-07-11 01:33:33.116863	User data modified or deleted
24	app_user	UPDATE	6	2026-08-02 19:27:50.040074	User data modified or deleted
25	app_user	UPDATE	6	2026-08-02 19:28:17.868507	User data modified or deleted
26	app_user	DELETE	6	2026-08-02 19:28:38.58461	User data modified or deleted
27	app_user	UPDATE	11	2026-08-02 20:58:12.287813	User data modified or deleted
28	app_user	UPDATE	11	2026-08-02 20:59:46.61581	User data modified or deleted
29	ride	DELETE	1	2026-08-03 17:13:31.714582	Ride ID #4 from maharagama to colombo was DELETE
30	ride	UPDATE	3	2026-08-06 08:45:53.224804	Ride ID #8 from maharagama to colombo was UPDATE
31	ride	UPDATE	3	2026-08-06 08:45:55.273215	Ride ID #8 from maharagama to colombo was UPDATE
32	app_user	UPDATE	1	2026-12-11 23:37:50.31898	User Profile: Sithum Admin was UPDATE
33	app_user	UPDATE	2	2026-12-11 23:37:50.380256	User Profile: Kamal Driver was UPDATE
34	app_user	UPDATE	3	2026-12-11 23:37:50.389357	User Profile: Nimal Passenger was UPDATE
\.


--
-- Data for Name: city_route; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.city_route (route_id, start_location, end_location, distance_km) FROM stdin;
1	maharagama	colombo	15.50
2	nugegoda	colombo	10.20
3	kandy	colombo	115.00
4	galle	colombo	125.40
\.


--
-- Data for Name: driver; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.driver (driver_id, user_id, license_number, is_available, rating, current_city) FROM stdin;
6	11	2233	f	5.00	nugegoda
7	12	9909	t	5.00	maharagama
1	2	WP-BCC-1234	f	5.00	maharagama
\.


--
-- Data for Name: passenger; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.passenger (passenger_id, user_id, rating) FROM stdin;
1	3	5.00
3	13	5.00
\.


--
-- Data for Name: payment; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.payment (payment_id, ride_id, amount, payment_method, status, paid_at) FROM stdin;
1	1	2060.00	cash	completed	2026-07-10 22:05:54.127088
2	2	2060.00	cash	completed	2026-07-11 00:30:05.782375
3	3	2060.00	cash	completed	2026-08-02 18:34:41.915569
7	8	2060.00	cash	completed	2026-08-06 08:45:55.273215
\.


--
-- Data for Name: promotion; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.promotion (promo_id, promo_code, discount_percentage, expiry_date) FROM stdin;
\.


--
-- Data for Name: review; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.review (review_id, ride_id, reviewer_id, rating, comment, created_at) FROM stdin;
\.


--
-- Data for Name: ride; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.ride (ride_id, passenger_id, driver_id, pickup_location, drop_location, status, fare, requested_at) FROM stdin;
1	1	1	maharagama	colombo	completed	2060.00	2026-07-10 22:04:54.825791
2	1	1	colombo	maharagama	completed	2060.00	2026-07-11 00:28:48.588944
3	1	1	colombo	maharagama	completed	2060.00	2026-07-30 14:04:12.409137
7	1	\N	nugegoda	colombo	requested	560.00	2026-08-02 21:01:44.279663
8	3	1	maharagama	colombo	completed	2060.00	2026-08-06 08:45:21.989362
\.


--
-- Data for Name: service_zone; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.service_zone (zone_id, zone_name, city) FROM stdin;
\.


--
-- Data for Name: vehicle; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.vehicle (vehicle_id, driver_id, type_id, plate_number, model, color) FROM stdin;
1	1	2	WP-KV-8888	Toyota Prius	black
6	6	3	wp-8877	NS	white
7	7	2	wp-112244	prius	white
\.


--
-- Data for Name: vehicle_type; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.vehicle_type (type_id, type_name, base_fare, per_km_rate) FROM stdin;
1	Tuk	100.00	80.00
2	Car	200.00	120.00
3	Bike	50.00	50.00
\.


--
-- Name: admin_admin_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.admin_admin_id_seq', 1, false);


--
-- Name: app_user_user_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.app_user_user_id_seq', 13, true);


--
-- Name: audit_log_log_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.audit_log_log_id_seq', 34, true);


--
-- Name: city_route_route_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.city_route_route_id_seq', 4, true);


--
-- Name: driver_driver_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.driver_driver_id_seq', 7, true);


--
-- Name: passenger_passenger_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.passenger_passenger_id_seq', 3, true);


--
-- Name: payment_payment_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.payment_payment_id_seq', 7, true);


--
-- Name: promotion_promo_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.promotion_promo_id_seq', 1, false);


--
-- Name: review_review_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.review_review_id_seq', 1, false);


--
-- Name: ride_ride_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ride_ride_id_seq', 8, true);


--
-- Name: service_zone_zone_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.service_zone_zone_id_seq', 1, false);


--
-- Name: vehicle_type_type_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vehicle_type_type_id_seq', 3, true);


--
-- Name: vehicle_vehicle_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vehicle_vehicle_id_seq', 7, true);


--
-- Name: admin admin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_pkey PRIMARY KEY (admin_id);


--
-- Name: app_user app_user_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.app_user
    ADD CONSTRAINT app_user_email_key UNIQUE (email);


--
-- Name: app_user app_user_phone_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.app_user
    ADD CONSTRAINT app_user_phone_key UNIQUE (phone);


--
-- Name: app_user app_user_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.app_user
    ADD CONSTRAINT app_user_pkey PRIMARY KEY (user_id);


--
-- Name: audit_log audit_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_log
    ADD CONSTRAINT audit_log_pkey PRIMARY KEY (log_id);


--
-- Name: city_route city_route_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.city_route
    ADD CONSTRAINT city_route_pkey PRIMARY KEY (route_id);


--
-- Name: driver driver_license_number_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driver
    ADD CONSTRAINT driver_license_number_key UNIQUE (license_number);


--
-- Name: driver driver_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driver
    ADD CONSTRAINT driver_pkey PRIMARY KEY (driver_id);


--
-- Name: passenger passenger_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passenger
    ADD CONSTRAINT passenger_pkey PRIMARY KEY (passenger_id);


--
-- Name: payment payment_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment
    ADD CONSTRAINT payment_pkey PRIMARY KEY (payment_id);


--
-- Name: promotion promotion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promotion
    ADD CONSTRAINT promotion_pkey PRIMARY KEY (promo_id);


--
-- Name: promotion promotion_promo_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promotion
    ADD CONSTRAINT promotion_promo_code_key UNIQUE (promo_code);


--
-- Name: review review_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_pkey PRIMARY KEY (review_id);


--
-- Name: ride ride_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ride
    ADD CONSTRAINT ride_pkey PRIMARY KEY (ride_id);


--
-- Name: service_zone service_zone_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_zone
    ADD CONSTRAINT service_zone_pkey PRIMARY KEY (zone_id);


--
-- Name: vehicle vehicle_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle
    ADD CONSTRAINT vehicle_pkey PRIMARY KEY (vehicle_id);


--
-- Name: vehicle vehicle_plate_number_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle
    ADD CONSTRAINT vehicle_plate_number_key UNIQUE (plate_number);


--
-- Name: vehicle_type vehicle_type_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle_type
    ADD CONSTRAINT vehicle_type_pkey PRIMARY KEY (type_id);


--
-- Name: vehicle_type vehicle_type_type_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle_type
    ADD CONSTRAINT vehicle_type_type_name_key UNIQUE (type_name);


--
-- Name: idx_app_user_lower_email; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_app_user_lower_email ON public.app_user USING btree (lower((email)::text));


--
-- Name: idx_driver_search; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_driver_search ON public.driver USING btree (user_id, is_available, lower((current_city)::text));


--
-- Name: idx_ride_pending_requests; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_ride_pending_requests ON public.ride USING btree (ride_id) WHERE ((status)::text = 'requested'::text);


--
-- Name: idx_ride_pickup_location; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_ride_pickup_location ON public.ride USING btree (lower((pickup_location)::text));


--
-- Name: ride trg_audit_ride; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_audit_ride AFTER DELETE OR UPDATE ON public.ride FOR EACH ROW EXECUTE FUNCTION public.log_system_changes();


--
-- Name: app_user trg_audit_user; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_audit_user AFTER DELETE OR UPDATE ON public.app_user FOR EACH ROW EXECUTE FUNCTION public.log_system_changes();


--
-- Name: admin admin_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.app_user(user_id) ON DELETE CASCADE;


--
-- Name: driver driver_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.driver
    ADD CONSTRAINT driver_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.app_user(user_id) ON DELETE CASCADE;


--
-- Name: passenger passenger_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.passenger
    ADD CONSTRAINT passenger_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.app_user(user_id) ON DELETE CASCADE;


--
-- Name: payment payment_ride_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment
    ADD CONSTRAINT payment_ride_id_fkey FOREIGN KEY (ride_id) REFERENCES public.ride(ride_id) ON DELETE CASCADE;


--
-- Name: review review_reviewer_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_reviewer_id_fkey FOREIGN KEY (reviewer_id) REFERENCES public.app_user(user_id) ON DELETE CASCADE;


--
-- Name: review review_ride_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_ride_id_fkey FOREIGN KEY (ride_id) REFERENCES public.ride(ride_id) ON DELETE CASCADE;


--
-- Name: ride ride_driver_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ride
    ADD CONSTRAINT ride_driver_id_fkey FOREIGN KEY (driver_id) REFERENCES public.driver(driver_id) ON DELETE SET NULL;


--
-- Name: ride ride_passenger_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ride
    ADD CONSTRAINT ride_passenger_id_fkey FOREIGN KEY (passenger_id) REFERENCES public.passenger(passenger_id) ON DELETE SET NULL;


--
-- Name: vehicle vehicle_driver_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle
    ADD CONSTRAINT vehicle_driver_id_fkey FOREIGN KEY (driver_id) REFERENCES public.driver(driver_id) ON DELETE CASCADE;


--
-- Name: vehicle vehicle_type_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicle
    ADD CONSTRAINT vehicle_type_id_fkey FOREIGN KEY (type_id) REFERENCES public.vehicle_type(type_id) ON DELETE SET NULL;


--
-- Name: ride admin_ride_policy; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY admin_ride_policy ON public.ride TO admin_role USING (true);


--
-- Name: ride driver_ride_policy; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY driver_ride_policy ON public.ride TO driver_role USING ((((status)::text = 'requested'::text) OR (driver_id = ( SELECT driver.driver_id
   FROM public.driver
  WHERE (driver.user_id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::integer)))));


--
-- Name: ride passenger_ride_policy; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY passenger_ride_policy ON public.ride TO passenger_role USING ((passenger_id = ( SELECT passenger.passenger_id
   FROM public.passenger
  WHERE (passenger.user_id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::integer))));


--
-- Name: ride; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.ride ENABLE ROW LEVEL SECURITY;

--
-- Name: SCHEMA public; Type: ACL; Schema: -; Owner: -
--

GRANT USAGE ON SCHEMA public TO admin_role;
GRANT USAGE ON SCHEMA public TO driver_role;
GRANT USAGE ON SCHEMA public TO passenger_role;
GRANT USAGE ON SCHEMA public TO nimal1;


--
-- Name: FUNCTION armor(bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.armor(bytea) TO admin_role;


--
-- Name: FUNCTION armor(bytea, text[], text[]); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.armor(bytea, text[], text[]) TO admin_role;


--
-- Name: FUNCTION check_user_login(p_email character varying, p_password text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.check_user_login(p_email character varying, p_password text) TO admin_role;
GRANT ALL ON FUNCTION public.check_user_login(p_email character varying, p_password text) TO driver_role;
GRANT ALL ON FUNCTION public.check_user_login(p_email character varying, p_password text) TO passenger_role;


--
-- Name: PROCEDURE create_ride_request(IN p_user_id integer, IN p_pickup character varying, IN p_drop character varying, IN p_vehicle_type character varying); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON PROCEDURE public.create_ride_request(IN p_user_id integer, IN p_pickup character varying, IN p_drop character varying, IN p_vehicle_type character varying) TO passenger_role;


--
-- Name: FUNCTION crypt(text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.crypt(text, text) TO admin_role;


--
-- Name: FUNCTION dearmor(text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.dearmor(text) TO admin_role;


--
-- Name: FUNCTION decrypt(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.decrypt(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION decrypt_iv(bytea, bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.decrypt_iv(bytea, bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION digest(bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.digest(bytea, text) TO admin_role;


--
-- Name: FUNCTION digest(text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.digest(text, text) TO admin_role;


--
-- Name: FUNCTION encrypt(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.encrypt(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION encrypt_iv(bytea, bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.encrypt_iv(bytea, bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION fips_mode(); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.fips_mode() TO admin_role;


--
-- Name: FUNCTION gen_random_bytes(integer); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.gen_random_bytes(integer) TO admin_role;


--
-- Name: FUNCTION gen_random_uuid(); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.gen_random_uuid() TO admin_role;


--
-- Name: FUNCTION gen_salt(text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.gen_salt(text) TO admin_role;


--
-- Name: FUNCTION gen_salt(text, integer); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.gen_salt(text, integer) TO admin_role;


--
-- Name: TABLE ride; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.ride TO admin_role;
GRANT SELECT ON TABLE public.ride TO driver_role;
GRANT SELECT ON TABLE public.ride TO passenger_role;
GRANT SELECT ON TABLE public.ride TO nimal1;


--
-- Name: COLUMN ride.passenger_id; Type: ACL; Schema: public; Owner: -
--

GRANT INSERT(passenger_id) ON TABLE public.ride TO passenger_role;


--
-- Name: COLUMN ride.driver_id; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(driver_id) ON TABLE public.ride TO driver_role;


--
-- Name: COLUMN ride.pickup_location; Type: ACL; Schema: public; Owner: -
--

GRANT INSERT(pickup_location) ON TABLE public.ride TO passenger_role;


--
-- Name: COLUMN ride.drop_location; Type: ACL; Schema: public; Owner: -
--

GRANT INSERT(drop_location) ON TABLE public.ride TO passenger_role;


--
-- Name: COLUMN ride.status; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(status) ON TABLE public.ride TO driver_role;
GRANT INSERT(status),UPDATE(status) ON TABLE public.ride TO passenger_role;


--
-- Name: FUNCTION hmac(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.hmac(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION hmac(text, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.hmac(text, text, text) TO admin_role;


--
-- Name: FUNCTION log_user_changes(); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.log_user_changes() TO admin_role;


--
-- Name: FUNCTION pgp_armor_headers(text, OUT key text, OUT value text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_armor_headers(text, OUT key text, OUT value text) TO admin_role;


--
-- Name: FUNCTION pgp_key_id(bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_key_id(bytea) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt(bytea, bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt(bytea, bytea) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt(bytea, bytea, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt(bytea, bytea, text, text) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt_bytea(bytea, bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt_bytea(bytea, bytea) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt_bytea(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt_bytea(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_pub_decrypt_bytea(bytea, bytea, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_decrypt_bytea(bytea, bytea, text, text) TO admin_role;


--
-- Name: FUNCTION pgp_pub_encrypt(text, bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_encrypt(text, bytea) TO admin_role;


--
-- Name: FUNCTION pgp_pub_encrypt(text, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_encrypt(text, bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_pub_encrypt_bytea(bytea, bytea); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_encrypt_bytea(bytea, bytea) TO admin_role;


--
-- Name: FUNCTION pgp_pub_encrypt_bytea(bytea, bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_pub_encrypt_bytea(bytea, bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_decrypt(bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_decrypt(bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_decrypt(bytea, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_decrypt(bytea, text, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_decrypt_bytea(bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_decrypt_bytea(bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_decrypt_bytea(bytea, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_decrypt_bytea(bytea, text, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_encrypt(text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_encrypt(text, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_encrypt(text, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_encrypt(text, text, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_encrypt_bytea(bytea, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_encrypt_bytea(bytea, text) TO admin_role;


--
-- Name: FUNCTION pgp_sym_encrypt_bytea(bytea, text, text); Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON FUNCTION public.pgp_sym_encrypt_bytea(bytea, text, text) TO admin_role;


--
-- Name: TABLE admin; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.admin TO admin_role;


--
-- Name: SEQUENCE admin_admin_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.admin_admin_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.admin_admin_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.admin_admin_id_seq TO passenger_role;


--
-- Name: TABLE app_user; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.app_user TO admin_role;
GRANT SELECT ON TABLE public.app_user TO driver_role;
GRANT SELECT ON TABLE public.app_user TO passenger_role;


--
-- Name: COLUMN app_user.password_hash; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(password_hash) ON TABLE public.app_user TO driver_role;
GRANT UPDATE(password_hash) ON TABLE public.app_user TO passenger_role;


--
-- Name: COLUMN app_user.is_password_reset; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(is_password_reset) ON TABLE public.app_user TO driver_role;
GRANT UPDATE(is_password_reset) ON TABLE public.app_user TO passenger_role;


--
-- Name: SEQUENCE app_user_user_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.app_user_user_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.app_user_user_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.app_user_user_id_seq TO passenger_role;


--
-- Name: TABLE audit_log; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.audit_log TO admin_role;


--
-- Name: SEQUENCE audit_log_log_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.audit_log_log_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.audit_log_log_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.audit_log_log_id_seq TO passenger_role;


--
-- Name: TABLE city_route; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.city_route TO admin_role;
GRANT SELECT ON TABLE public.city_route TO driver_role;
GRANT SELECT ON TABLE public.city_route TO passenger_role;


--
-- Name: SEQUENCE city_route_route_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.city_route_route_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.city_route_route_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.city_route_route_id_seq TO passenger_role;


--
-- Name: TABLE driver; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.driver TO admin_role;
GRANT SELECT ON TABLE public.driver TO driver_role;


--
-- Name: COLUMN driver.is_available; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(is_available) ON TABLE public.driver TO driver_role;


--
-- Name: COLUMN driver.current_city; Type: ACL; Schema: public; Owner: -
--

GRANT UPDATE(current_city) ON TABLE public.driver TO driver_role;


--
-- Name: SEQUENCE driver_driver_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.driver_driver_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.driver_driver_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.driver_driver_id_seq TO passenger_role;


--
-- Name: TABLE passenger; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.passenger TO admin_role;
GRANT SELECT ON TABLE public.passenger TO passenger_role;


--
-- Name: SEQUENCE passenger_passenger_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.passenger_passenger_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.passenger_passenger_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.passenger_passenger_id_seq TO passenger_role;


--
-- Name: TABLE payment; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.payment TO admin_role;


--
-- Name: SEQUENCE payment_payment_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.payment_payment_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.payment_payment_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.payment_payment_id_seq TO passenger_role;


--
-- Name: TABLE promotion; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.promotion TO admin_role;


--
-- Name: SEQUENCE promotion_promo_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.promotion_promo_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.promotion_promo_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.promotion_promo_id_seq TO passenger_role;


--
-- Name: TABLE review; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.review TO admin_role;


--
-- Name: SEQUENCE review_review_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.review_review_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.review_review_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.review_review_id_seq TO passenger_role;


--
-- Name: SEQUENCE ride_ride_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.ride_ride_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.ride_ride_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.ride_ride_id_seq TO passenger_role;


--
-- Name: TABLE service_zone; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.service_zone TO admin_role;


--
-- Name: SEQUENCE service_zone_zone_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.service_zone_zone_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.service_zone_zone_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.service_zone_zone_id_seq TO passenger_role;


--
-- Name: TABLE vehicle; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.vehicle TO admin_role;
GRANT SELECT ON TABLE public.vehicle TO driver_role;


--
-- Name: TABLE vehicle_type; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON TABLE public.vehicle_type TO admin_role;
GRANT SELECT ON TABLE public.vehicle_type TO driver_role;
GRANT SELECT ON TABLE public.vehicle_type TO passenger_role;


--
-- Name: SEQUENCE vehicle_type_type_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.vehicle_type_type_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.vehicle_type_type_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.vehicle_type_type_id_seq TO passenger_role;


--
-- Name: SEQUENCE vehicle_vehicle_id_seq; Type: ACL; Schema: public; Owner: -
--

GRANT ALL ON SEQUENCE public.vehicle_vehicle_id_seq TO admin_role;
GRANT SELECT,USAGE ON SEQUENCE public.vehicle_vehicle_id_seq TO driver_role;
GRANT SELECT,USAGE ON SEQUENCE public.vehicle_vehicle_id_seq TO passenger_role;


--
-- PostgreSQL database dump complete
--

\unrestrict ind9ELTsGLYg5VGAAhxDKODSKy6ceEydyS5rzqMkEX2yrW7vr80b2zEsnm6m1Xh

