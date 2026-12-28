# Δοκιμή Δ1: ένα δικό σας domain πάνω στην πλατφόρμα

Κατάσταση 28/12/2026. Έγιναν τα βήματα 1 έως 4, που μόνο κοιτάζουν. Δεν έχει αλλάξει καμία ρύθμιση, και καμία δεν αλλάζει χωρίς να το εγκρίνετε πρώτα. Οι οδηγίες της Cloudflare και του RunCloud ελέγχθηκαν την ίδια μέρα.

## Με δυο λόγια

Συνδέουμε ένα δοκιμαστικό domain στο Cloudflare και βλέπουμε αν φτάνει στην εφαρμογή με σωστό πιστοποιητικό. Δεν αλλάζει κώδικας, και τα σημερινά καταστήματα μένουν όπως είναι.

**Τι θα δείτε στο τέλος:** το εικονίδιό μας ανοίγει στο δικό σας domain, αλλά η αρχική του γράφει «404 Not Found». Αυτό είναι επιτυχία. Η σελίδα κράτησης θα ανοίξει εκεί μόνο μετά την εργασία Δ2, που αλλάζει την εφαρμογή.

## Τι χρειάζεται πριν

| Τι | Ποιος |
| --- | --- |
| Πρόσβαση στον λογαριασμό Cloudflare του `kleiseradevou.gr` | Εσείς |
| Κάρτα πληρωμής στο Cloudflare. [Τη ζητά για την ενεργοποίηση](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/start/enable/), εκτός από το πακέτο Enterprise. Τα [πρώτα 100 domains είναι δωρεάν](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/plans/) | Εσείς |
| Πρόσβαση στο RunCloud, όπου γίνεται η διαχείριση του server | Εσείς, υπάρχει |
| Ένα domain δικό σας, με πρόσβαση στις εγγραφές του | Εσείς |

Παρακάτω γράφω `rantevou-test.domain.gr`. Βάλτε το δικό σας domain, με ένα όνομα μπροστά που **δεν χρησιμοποιείται ήδη**. Έτσι η ιστοσελίδα και το email του domain δεν επηρεάζονται.

## Α. Μόνο κοιτάζουμε

Δεν αλλάζει τίποτα, άρα δεν υπάρχει αναίρεση. Σημειώστε τις απαντήσεις.

| # | Πού | Τι κοιτάμε | Γιατί |
| --- | --- | --- | --- |
| 1 | Cloudflare, αρχική του `kleiseradevou.gr` | Ποιο πακέτο έχει | Καθορίζει τις δυνατότητες |
| 2 | Cloudflare, SSL/TLS, Overview | Ποια λειτουργία γράφει: Full, Full (strict) ή άλλη | Από αυτήν εξαρτάται το βήμα 7 |
| 3 | Cloudflare, DNS | Πού δείχνει το `kleiseradevou.gr`, και ότι δεν υπάρχει ήδη εγγραφή `app` | Το χρειάζεται το βήμα 5 |
| 4 | RunCloud, η εφαρμογή, Domains και SSL | Ποια domains έχει, και αν το SSL είναι Basic ή Advanced | Εκεί προστίθεται το δοκιμαστικό domain |

**Αποτέλεσμα των 1 έως 3:** δεν υπάρχει εγγραφή `app`, η νέα θα είναι τύπου A όπως του `kleiseradevou.gr`, και το βήμα 7 **χρειάζεται**. Η σελίδα Custom Hostnames ανοίγει ήδη χωρίς κουμπί Enable και είναι άδεια. Δεν φάνηκε πεδίο Fallback Origin, άρα το βήμα 6 θα το επιβεβαιώσει.

**Αποτέλεσμα του 4:** η εφαρμογή έχει ένα domain, το `kleiseradevou.gr`, με όλα τα subdomains του, και πιστοποιητικό που ανέβηκε με το χέρι. Άρα το δοκιμαστικό domain πρέπει να προστεθεί με το βήμα 8, και τα βήματα 7 και 8 μένουν όπως είναι. Δεν άνοιξα τη σελίδα του πιστοποιητικού, γιατί μπορεί να δείχνει το ιδιωτικό κλειδί. Άρα δεν ξέρω αν το SSL είναι Basic ή Advanced ούτε πότε λήγει.

Αν το βήμα 2 γράφει **Flexible** ή **Off**, σταματάμε εκεί και το κοιτάμε πρώτα χωριστά.

## Β. Οι αλλαγές, με αυτή τη σειρά

| # | Πού | Τι κάνουμε | Αναίρεση |
| --- | --- | --- | --- |
| 5 | Cloudflare, DNS | Νέα εγγραφή `app`, ίδιου τύπου και με ίδιο προορισμό όπως το `kleiseradevou.gr`, με **πορτοκαλί σύννεφο** (Proxied) | Διαγραφή της εγγραφής |
| 6 | Cloudflare, SSL/TLS, Custom Hostnames | Enable και στοιχεία πληρωμής. Στο Fallback Origin γράφουμε `app.kleiseradevou.gr` και περιμένουμε να γίνει **Active** | Αφαίρεση του Fallback Origin. Οδηγία για πλήρη απενεργοποίηση δεν βρήκα. Χωρίς domains μέσα δεν υπάρχει τι να χρεωθεί |
| 7 | Cloudflare, Rules, Configuration Rules | **Μόνο αν το βήμα 2 έγραφε Full (strict).** Κανόνας: Hostname ίσο με `rantevou-test.domain.gr`, SSL **Full** | Διαγραφή του κανόνα |
| 8 | RunCloud, η εφαρμογή, Domains | [Add New Domain](https://runcloud.io/docs/updating-a-web-applications-domain), τύπος **Alias**, `rantevou-test.domain.gr`, χωρίς www. **Όχι** Primary και όχι Redirect | «...» δίπλα στο domain, Delete Domain |
| 9 | Cloudflare, SSL/TLS, Custom Hostnames | Add Custom Hostname, `rantevou-test.domain.gr`, επικύρωση **HTTP**, χωρίς Custom Origin | Επιλογή του domain, Delete |
| 10 | Εκεί που είναι οι εγγραφές του δοκιμαστικού domain | CNAME, όνομα `rantevou-test`, προορισμός `app.kleiseradevou.gr`. Αν και αυτό είναι στο Cloudflare, με **γκρι σύννεφο** (DNS only) | Διαγραφή της εγγραφής |
| 11 | Cloudflare, Custom Hostnames | Περιμένουμε να γράψει **Active** και στο Hostname status και στο Certificate status | Δεν χρειάζεται |

Μετά το 5 και μετά το 8 ανοίγουμε το `kleiseradevou.gr` και ένα κατάστημα. Αν κάτι δεν ανοίγει, αναιρούμε αμέσως το τελευταίο βήμα.

### Γιατί υπάρχει το βήμα 7

Στο Full (strict) ο server πρέπει να δείχνει [πιστοποιητικό με το ίδιο όνομα](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/) που ζήτησε ο επισκέπτης. Ο server έχει μόνο για το `kleiseradevou.gr`, άρα το δοκιμαστικό domain θα έβγαζε σφάλμα 526. Ο κανόνας χαλαρώνει αυτόν τον έλεγχο **μόνο για το δοκιμαστικό domain**. Η σύνδεση μένει κρυπτογραφημένη. **Μην αλλάξετε τη γενική ρύθμιση**, γιατί αφορά όλα τα καταστήματα.

## Γ. Πέρασε ή όχι

| Ανοίγουμε | Περιμένουμε | Τι σημαίνει |
| --- | --- | --- |
| `https://rantevou-test.domain.gr/favicon.svg` | Το εικονίδιό μας, χωρίς προειδοποίηση ασφαλείας | Το πιστοποιητικό και ο server δουλεύουν |
| `https://rantevou-test.domain.gr/` | Λευκή σελίδα «404 Not Found» | Η εφαρμογή απάντησε και, σωστά, δεν ξέρει ακόμη το domain |
| `https://kleiseradevou.gr` και ένα κατάστημα | Όπως πριν | Δεν επηρεάστηκε τίποτα |

Αν δεν πετύχει:

| Βλέπουμε | Πιθανή αιτία |
| --- | --- |
| Σφάλμα 526 | Λείπει ή δεν ταιριάζει ο κανόνας του βήματος 7 |
| Σφάλμα 525 | Ο server δεν δέχεται ασφαλή σύνδεση για αυτό το όνομα. Θέλει δικό του πιστοποιητικό στο RunCloud |
| Σφάλμα 1014 | Υπάρχει το CNAME αλλά λείπει το domain από τα Custom Hostnames |
| Άλλη σελίδα ή άλλο εικονίδιο | Ο server δεν ξέρει το domain. Κοιτάμε το βήμα 8 |
| Μένει σε Pending | Λάθος CNAME, ή η εγγραφή CAA του domain δεν επιτρέπει την έκδοση |

## Δ. Πλήρης αναίρεση

Με αυτή τη σειρά: **10, 9, 8, 7, 6, 5**. Πρώτα φεύγει το CNAME, αλλιώς το δοκιμαστικό domain δείχνει σφάλμα όσο υπάρχει. Αν η δοκιμή πετύχει, κρατάμε τα 5 και 6 για το Δ2 και αναιρούμε τα υπόλοιπα.

## Τι θα αποφασίσουμε από το αποτέλεσμα

1. **Κάθε domain χωριστά στο RunCloud ή όλα μαζί;** Αν χρειάζεται το βήμα 8 για κάθε κατάστημα, το αυτοματοποιούμε ή ρυθμίζουμε τον server να δέχεται κάθε domain που του στέλνει το Cloudflare.
2. **Πιστοποιητικό στον server.** Είτε ένας κανόνας Full για τα domains των καταστημάτων, που είναι απλός αλλά με λιγότερο έλεγχο, είτε πιστοποιητικό ανά domain, που είναι πιο αυστηρό αλλά θέλει αυτοματισμό. Προτείνω το δεύτερο, αν το RunCloud το κάνει αξιόπιστα.
3. **Το όνομα που θα γράφουν τα καταστήματα στο CNAME.** Δεν αλλάζει εύκολα μετά. Το `app` το διάλεξα για τη δοκιμή, επειδή κανένα κατάστημα δεν μπορεί να το πάρει. Για τα κανονικά προτείνω `connect.kleiseradevou.gr`, που πρέπει πρώτα να δεσμευτεί στην εφαρμογή.

## Τι δεν γνωρίζω ακόμη

Στον server είδα μόνο ό,τι δείχνει το RunCloud. Τον μοιράζονται και άλλα site, άρα μετά το βήμα 8 ελέγχουμε και ένα από αυτά. Τα ονόματα των μενού μπορεί να διαφέρουν λίγο.

## Πηγές

- Cloudflare: [ξεκίνημα](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/start/getting-started/), [ενεργοποίηση](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/start/enable/), [επικύρωση HTTP](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/security/certificate-management/issue-and-validate/validate-certificates/http/), [σύνδεση με τον server](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/start/advanced-settings/custom-origin/), [λειτουργία Full](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full/), [αφαίρεση domain](https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/domain-support/remove-custom-hostnames/), [προτεραιότητα και σφάλμα 1014](https://developers.cloudflare.com/ssl/reference/certificate-and-hostname-priority/)
- RunCloud: [domains](https://runcloud.io/docs/updating-a-web-applications-domain), [πιστοποιητικά](https://runcloud.io/docs/ssl-tls-certificate)
