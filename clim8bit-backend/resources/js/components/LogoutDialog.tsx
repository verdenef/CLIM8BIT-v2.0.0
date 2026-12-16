import { useAuth } from "@/hooks/useAuth";
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from "./ui/alert-dialog";

export function LogoutDialog({ onClose }: { onClose: () => void }) {
  const { logout } = useAuth();

  return (
    <AlertDialog open onOpenChange={(open) => !open && onClose()}>
      <AlertDialogContent className="bg-black/95 border-2 border-white/30">
        <AlertDialogHeader>
          <AlertDialogTitle className="pixel-title text-white text-lg">
            CONFIRM LOGOUT
          </AlertDialogTitle>
          <AlertDialogDescription className="pixel-text-xs text-white/80 mt-2">
            Are you sure you want to logout?
          </AlertDialogDescription>
        </AlertDialogHeader>
        <AlertDialogFooter className="mt-4 gap-2">
          <AlertDialogCancel className="pixel-button bg-white/10 hover:bg-white/20 text-white border-white/30">
            CANCEL
          </AlertDialogCancel>
          <AlertDialogAction
            onClick={async () => {
              await logout().catch(() => undefined);
              window.location.reload();
            }}
            className="pixel-button bg-red-600 hover:bg-red-700 text-white"
          >
            LOGOUT
          </AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  );
}
