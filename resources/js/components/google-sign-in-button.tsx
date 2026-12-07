import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/google';

export default function GoogleSignInButton({
    className,
}: {
    className?: string;
}) {
    return (
        <Button asChild className={className}>
            <a href={redirect.url()}>Continue with Google</a>
        </Button>
    );
}
