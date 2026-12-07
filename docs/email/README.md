# Email signature

`outlook-signature.html` is Chris's Outlook signature (light, 7 Dec 2026): the cg mark, name, "Websites, AI
help, care plans and content for small businesses", Start a project (/start), chrisgarlick.com,
hello@chrisgarlick.com and Instagram @chrisgarlick.ai. The mark loads from
https://chrisgarlick.com/images/brand/mark-512.png, so keep that file at that path.

Outpost's prospect emails don't use it: Graph sends don't add the Outlook signature, and first-contact emails
stay plain text (outpost's own Signature setting).

## Install

The editors take a pasted, rendered signature, not HTML source. So first open the file in a browser:

    open -a Safari ~/dev/chris/portfolio/docs/email/outlook-signature.html

Then select everything on the page (Cmd+A), copy (Cmd+C), and paste into the signature editor:

- **Outlook on the web** (outlook.office.com): Settings, Mail, Compose and reply, Email signature, New
  signature. Paste, name it "Chris", and set it as the default for new messages and for replies and forwards.
  Save.
- **New Outlook for Mac:** Outlook, Settings, Signatures. Add, paste, and pick it as the default for new
  messages and replies. It may sync from the web one if roaming signatures are on.
- **Outlook on iPhone:** the app's signature is plain text only. Settings, Signature, then type:
  `Chris Garlick · chrisgarlick.com`.

Send a test to yourself and check the mark shows (some clients ask to "load images" first) and the links work.
