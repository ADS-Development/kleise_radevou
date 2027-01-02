import { watchBooking } from './lostBooking';

/*
 * The entry that watches for a booking script that never came: an entry of the admin build, linked
 * beside the mount on every page of a business that holds one. A module, so it runs once the page
 * above it is parsed.
 */
watchBooking(document, window);
